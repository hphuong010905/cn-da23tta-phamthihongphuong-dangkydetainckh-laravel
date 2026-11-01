<?php

namespace Tests\Feature\Auth;

use App\Actions\Accounts\ProvisionInternalUser;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use InvalidArgumentException;
use Tests\TestCase;

class SchoolStaffAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_verified_admin_can_open_or_submit_staff_management_pages(): void
    {
        $this->get(route('admin.staff.index'))->assertRedirect(route('login'));
        $this->get(route('admin.staff.create'))->assertRedirect(route('login'));
        $this->post(route('admin.staff.store'), $this->payload())->assertRedirect(route('login'));

        foreach ([UserRole::Student, UserRole::Lecturer, UserRole::SchoolStaff] as $role) {
            $user = User::factory()->create(['role' => $role, 'approved_at' => $role === UserRole::Lecturer ? now() : null]);
            $this->actingAs($user)->get(route('admin.staff.index'))->assertForbidden();
            $this->get(route('admin.staff.create'))->assertForbidden();
            $this->post(route('admin.staff.store'), $this->payload())->assertForbidden();
        }

        $unverifiedAdmin = User::factory()->unverified()->create(['role' => UserRole::Admin]);
        $this->actingAs($unverifiedAdmin)->get(route('admin.staff.index'))
            ->assertRedirect(route('verification.notice'));
        $this->post(route('admin.staff.store'), $this->payload())
            ->assertRedirect(route('verification.notice'));

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->get(route('admin.staff.index'))->assertOk();
        $this->get(route('admin.staff.create'))->assertOk();
        $this->assertDatabaseCount('users', 5);
    }

    public function test_admin_can_create_unverified_staff_with_server_assigned_role_and_hashed_password(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->post(route('admin.staff.store'), $this->payload([
            'name' => '  Cán bộ thử nghiệm  ',
            'email' => '  STAFF@EXAMPLE.ORG  ',
            'role' => UserRole::Admin->value,
            'email_verified_at' => now()->toDateTimeString(),
            'approved_at' => now()->toDateTimeString(),
            'approved_by_user_id' => $admin->id,
        ]))->assertRedirect(route('admin.staff.index'))
            ->assertSessionHas('status', 'Đã cấp tài khoản cán bộ NCKH. Tài khoản cần xác minh email trước khi sử dụng.');

        $staff = User::where('email', 'staff@example.org')->firstOrFail();
        $this->assertSame('Cán bộ thử nghiệm', $staff->name);
        $this->assertSame(UserRole::SchoolStaff, $staff->role);
        $this->assertNull($staff->email_verified_at);
        $this->assertNull($staff->approved_at);
        $this->assertNull($staff->approved_by_user_id);
        $this->assertTrue(Hash::check('secret123', $staff->password));
        $this->assertNotSame('secret123', $staff->password);
        Notification::assertSentTo($staff, VerifyEmail::class);

        $this->get(route('admin.staff.index'))
            ->assertOk()->assertSee($staff->name)->assertSee($staff->email)
            ->assertSee('Chưa xác minh')->assertDontSee($staff->password);
    }

    public function test_list_has_empty_state_and_only_displays_school_staff_accounts(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)->get(route('admin.staff.index'))
            ->assertOk()->assertSee('Chưa có tài khoản cán bộ NCKH.');

        $staff = User::factory()->create(['role' => UserRole::SchoolStaff]);
        $student = User::factory()->create(['role' => UserRole::Student]);
        $this->get(route('admin.staff.index'))
            ->assertOk()->assertSee($staff->email)->assertDontSee($student->email)
            ->assertSee('Đã xác minh');
    }

    public function test_validation_rejects_duplicate_email_and_bad_password_without_flashing_passwords(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        User::factory()->create(['email' => 'existing@example.org', 'role' => UserRole::SchoolStaff]);

        $this->actingAs($admin)->post(route('admin.staff.store'), $this->payload([
            'name' => '  ',
            'email' => '  EXISTING@EXAMPLE.ORG ',
            'password' => 'short',
            'password_confirmation' => 'different',
        ]))->assertSessionHasErrors(['name', 'email', 'password'])
            ->assertSessionHas('_old_input.email', 'EXISTING@EXAMPLE.ORG')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');

        $this->post(route('admin.staff.store'), $this->payload([
            'name' => 'Cán bộ nhập lỗi',
            'email' => 'new@example.org',
            'password_confirmation' => 'không khớp',
        ]))->assertSessionHasErrors('password')
            ->assertSessionHas('_old_input.name', 'Cán bộ nhập lỗi')
            ->assertSessionHas('_old_input.email', 'new@example.org')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');

        $this->assertDatabaseCount('users', 2);
    }

    public function test_new_staff_must_verify_email_but_does_not_need_lecturer_approval(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)->post(route('admin.staff.store'), $this->payload())->assertRedirect();
        $staff = User::where('email', 'staff@example.org')->firstOrFail();

        auth()->logout();
        $this->post(route('login.store'), ['email' => $staff->email, 'password' => 'secret123'])
            ->assertRedirect(route('home'));
        $this->get(route('home'))->assertRedirect(route('verification.notice'));
        $this->get(route('app.school-staff'))->assertRedirect(route('verification.notice'));

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $staff->id,
            'hash' => sha1($staff->getEmailForVerification()),
        ]);
        $this->get($url)->assertRedirect(route('home'));
        $this->get(route('home'))->assertRedirect(route('app.school-staff'));
        $this->get(route('app.school-staff'))->assertOk();
        $this->get(route('admin.staff.index'))->assertForbidden();
        $this->assertNull($staff->fresh()->approved_at);
    }

    public function test_admin_navigation_includes_staff_and_marks_its_pages_active(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $response = $this->get(route('admin.staff.create'))->assertOk()
            ->assertSee('Cấp tài khoản cán bộ NCKH')
            ->assertSee('href="'.route('admin.staff.index').'"', false);

        $this->assertMatchesRegularExpression(
            '~<a href="'.preg_quote(route('admin.staff.index'), '~').'"\s+aria-current="page"~',
            $response->getContent()
        );
        $this->get(route('app.admin'))->assertOk()->assertSee('Cán bộ NCKH');
    }

    public function test_internal_provision_action_rejects_public_registration_roles(): void
    {
        $this->expectException(InvalidArgumentException::class);
        app(ProvisionInternalUser::class)->handle($this->payload(), UserRole::Student);
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Cán bộ kiểm thử',
            'email' => 'staff@example.org',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ], $overrides);
    }
}
