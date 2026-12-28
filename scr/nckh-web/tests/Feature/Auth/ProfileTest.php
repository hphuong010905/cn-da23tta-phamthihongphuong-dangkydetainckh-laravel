<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_sees_only_their_own_read_only_profile(): void
    {
        $student = User::factory()->create([
            'role' => UserRole::Student,
            'name' => 'Nguyễn Minh Anh',
            'student_code' => 'SV240001',
            'class_name' => 'CNTT 2024A',
        ]);
        User::factory()->create(['role' => UserRole::Student, 'student_code' => 'SV240099']);

        $this->actingAs($student->refresh())->get(route('account.profile'))
            ->assertOk()
            ->assertSeeTextInOrder(['Họ và tên', 'Nguyễn Minh Anh', 'Mã số sinh viên', 'SV240001', 'Lớp', 'CNTT 2024A'])
            ->assertDontSeeText('MSSV')
            ->assertDontSeeText('SV240099')
            ->assertDontSee('name="student_code"', false)
            ->assertDontSee('name="class_name"', false)
            ->assertDontSee('name="name"', false)
            ->assertSee(route('account.password.update'));

        $student->forceFill(['student_code' => null, 'class_name' => null])->save();
        $this->get(route('account.profile'))->assertOk()->assertSeeText('Chưa cập nhật');
    }

    public function test_other_roles_can_open_their_profile_even_while_awaiting_verification_or_approval(): void
    {
        $accounts = [
            User::factory()->unverified()->create(['role' => UserRole::Lecturer]),
            User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => null]),
            User::factory()->create(['role' => UserRole::SchoolStaff]),
            User::factory()->create(['role' => UserRole::Admin]),
        ];

        foreach ($accounts as $account) {
            $this->actingAs($account->refresh())->get(route('account.profile'))
                ->assertOk()
                ->assertSeeText($account->name)
                ->assertSeeText($account->email)
                ->assertSeeText($account->role->label())
                ->assertDontSeeText('Mã số sinh viên')
                ->assertSee(route('account.password.update'));
        }
    }

    public function test_guests_accounts_without_role_and_locked_accounts_cannot_use_the_profile(): void
    {
        $this->get(route('account.profile'))->assertRedirect(route('login'));
        $this->patch(route('account.password.update'), $this->passwordForm())->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => null]))->get(route('account.profile'))->assertForbidden();
        $this->patch(route('account.password.update'), $this->passwordForm())->assertForbidden();

        $locked = User::factory()->create(['role' => UserRole::Student, 'is_active' => false]);
        $this->actingAs($locked)->get(route('account.profile'))->assertRedirect(route('login'));
        $this->actingAs($locked)->patch(route('account.password.update'), $this->passwordForm())->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('password', $locked->fresh()->password));
    }

    public function test_password_change_keeps_profile_data_and_revokes_previous_sessions_and_remember_tokens(): void
    {
        $student = User::factory()->create([
            'role' => UserRole::Student,
            'name' => 'Nguyễn Minh Anh',
            'student_code' => 'SV240001',
            'class_name' => 'CNTT 2024A',
        ]);
        $other = User::factory()->create(['role' => UserRole::Student]);

        $this->post(route('login.store'), ['email' => $student->email, 'password' => 'password', 'remember' => true])
            ->assertRedirect(route('home'))
            ->assertSessionHas(EnsureAccountIsActive::PASSWORD_VERSION_KEY, 0);
        $oldRememberToken = $student->refresh()->getRememberToken();

        $this->patch(route('account.password.update'), $this->passwordForm() + [
            'user_id' => $other->id,
            'name' => 'Tên từ request',
            'student_code' => 'SV240099',
            'class_name' => 'Lớp từ request',
            'role' => UserRole::Admin->value,
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Đã đổi mật khẩu. Vui lòng đăng nhập lại.')
            ->assertSessionMissing(EnsureAccountIsActive::PASSWORD_VERSION_KEY);

        $this->assertGuest();
        $student->refresh();
        $this->assertTrue(Hash::check('mat-khau-moi-2026', $student->password));
        $this->assertFalse(Hash::check('password', $student->password));
        $this->assertTrue(Hash::check('password', $other->fresh()->password));
        $this->assertEquals(1, $student->passwordVersion());
        $this->assertSame(['Nguyễn Minh Anh', 'SV240001', 'CNTT 2024A', UserRole::Student],
            [$student->name, $student->student_code, $student->class_name, $student->role]);
        $this->assertNull($student->accountStatusStamp());
        $this->assertNull(Auth::guard('web')->getProvider()->retrieveByToken($student->id, $oldRememberToken));

        $this->actingAs($student)->withSession([EnsureAccountIsActive::PASSWORD_VERSION_KEY => 0])
            ->get(route('account.profile'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post(route('login.store'), ['email' => $student->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->post(route('login.store'), ['email' => $student->email, 'password' => 'mat-khau-moi-2026'])
            ->assertRedirect(route('home'))
            ->assertSessionHas(EnsureAccountIsActive::PASSWORD_VERSION_KEY, 1);
        $this->get(route('account.profile'))->assertOk();
    }

    public function test_invalid_passwords_cannot_update_the_account_and_are_not_flashed(): void
    {
        $account = User::factory()->create(['role' => UserRole::Lecturer])->refresh();
        $this->actingAs($account);

        $this->from(route('account.profile'))->patch(route('account.password.update'), $this->passwordForm(current: 'sai-mat-khau'))
            ->assertRedirect(route('account.profile'))
            ->assertSessionHasErrors('current_password')
            ->assertSessionMissing('_old_input.current_password')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');
        $this->patch(route('account.password.update'), $this->passwordForm(confirmation: 'khong-khop'))->assertSessionHasErrors('password');
        $this->patch(route('account.password.update'), $this->passwordForm(password: 'password'))->assertSessionHasErrors('password');
        $this->patch(route('account.password.update'), $this->passwordForm(password: str_repeat('á', 37)))->assertSessionHasErrors('password');

        $this->assertAuthenticatedAs($account);
        $this->assertSame($account->password, $account->fresh()->password);
        $this->assertSame(0, $account->fresh()->passwordVersion());
    }

    public function test_password_attempts_are_rate_limited_per_account(): void
    {
        $account = User::factory()->create(['role' => UserRole::SchoolStaff])->refresh();
        $this->actingAs($account);
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->patch(route('account.password.update'), $this->passwordForm(current: 'sai-mat-khau'))
                ->assertSessionHasErrors('current_password');
        }

        $this->patch(route('account.password.update'), $this->passwordForm())->assertTooManyRequests();
        $this->assertSame(0, $account->fresh()->passwordVersion());
    }

    public function test_profile_is_readable_before_the_new_migration_and_password_change_is_unavailable(): void
    {
        Schema::table('users', fn ($table) => $table->dropUnique(['student_code']));
        Schema::table('users', fn ($table) => $table->dropColumn(['student_code', 'class_name', 'password_version']));
        $account = User::factory()->create(['role' => UserRole::Student])->refresh();

        $this->actingAs($account)->get(route('account.profile'))
            ->assertOk()
            ->assertSeeText('Chưa cập nhật')
            ->assertSeeText('Tính năng đổi mật khẩu chưa sẵn sàng.')
            ->assertDontSee(route('account.password.update'));
        $this->patch(route('account.password.update'), $this->passwordForm())->assertServiceUnavailable();
        $this->assertTrue(Hash::check('password', $account->fresh()->password));
    }

    private function passwordForm(string $current = 'password', string $password = 'mat-khau-moi-2026', ?string $confirmation = null): array
    {
        return [
            'current_password' => $current,
            'password' => $password,
            'password_confirmation' => $confirmation ?? $password,
        ];
    }
}
