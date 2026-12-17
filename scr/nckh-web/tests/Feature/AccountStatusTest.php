<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AccountStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_accounts_include_all_roles_by_default_and_can_filter_by_role_and_email(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'email' => 'admin@example.test']);
        $student = User::factory()->create(['role' => UserRole::Student, 'email' => 'match-student@example.test']);
        $lecturer = User::factory()->create(['role' => UserRole::Lecturer, 'email' => 'match-lecturer@example.test']);
        $otherLecturer = User::factory()->create(['role' => UserRole::Lecturer, 'email' => 'different@example.test']);
        $staff = User::factory()->create(['role' => UserRole::SchoolStaff, 'email' => 'staff@example.test']);
        $unassigned = User::factory()->create(['role' => null, 'email' => 'unassigned@example.test']);

        $index = route('admin.accounts.index');
        $response = $this->actingAs($admin)->get($index)->assertOk()
            ->assertSee('Tất cả vai trò')->assertSee('Cán bộ NCKH')->assertSee('Đặt lại')
            ->assertViewHas('role', '');
        foreach ([$admin, $student, $lecturer, $otherLecturer, $staff, $unassigned] as $account) {
            $response->assertSeeText($account->email);
        }

        foreach ([$admin, $student, $staff] as $account) {
            $this->get(route('admin.accounts.index', ['role' => $account->role->value]))
                ->assertOk()->assertViewHas('accounts', fn ($items) => $items->total() === 1)
                ->assertSeeText($account->email);
        }
        $this->get(route('admin.accounts.index', ['role' => UserRole::Lecturer->value]))
            ->assertOk()->assertSeeText($lecturer->email)->assertSeeText($otherLecturer->email)
            ->assertDontSeeText($student->email);

        $this->get(route('admin.accounts.index', ['email' => 'match-']))
            ->assertOk()->assertSeeText($student->email)->assertSeeText($lecturer->email)
            ->assertDontSeeText($otherLecturer->email);

        $this->get(route('admin.accounts.index', ['email' => 'match-', 'role' => UserRole::Lecturer->value]))
            ->assertOk()->assertViewHas('email', 'match-')->assertViewHas('role', UserRole::Lecturer->value)
            ->assertSeeText($lecturer->email)->assertDontSeeText($student->email)->assertDontSeeText($otherLecturer->email);
        $this->get(route('admin.accounts.index', ['email' => 'absent-', 'role' => UserRole::Lecturer->value]))
            ->assertOk()->assertSeeText('Không tìm thấy tài khoản phù hợp.');
    }

    public function test_account_filters_reject_unknown_roles_and_arrays(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $target = User::factory()->create(['role' => UserRole::Student]);
        $index = route('admin.accounts.index');
        $this->actingAs($admin);

        $this->followingRedirects()->get(route('admin.accounts.index', ['role' => 'unknown-role']))
            ->assertOk()->assertSeeText('Vai trò được chọn không hợp lệ.');
        $this->get(route('admin.accounts.index', ['role' => [UserRole::Student->value]]))
            ->assertRedirect($index)->assertSessionHasErrors(['role' => 'Vai trò được chọn không hợp lệ.']);
        $this->post(route('admin.accounts.lock', ['account' => $target, 'role' => 'unknown-role']))
            ->assertRedirect($index)->assertSessionHasErrors('role');
        $this->assertFalse($target->refresh()->isLocked());
    }

    public function test_combined_filters_and_page_are_preserved_during_lock_and_unlock(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $target = User::factory()->create(['role' => UserRole::Lecturer, 'email' => 'group-oldest@example.test']);
        User::factory()->count(20)->sequence(fn ($sequence) => [
            'email' => 'group-'.$sequence->index.'@example.test',
        ])->create(['role' => UserRole::Lecturer]);
        User::factory()->create(['role' => UserRole::Student, 'email' => 'group-student@example.test']);

        $filters = ['email' => 'group-', 'role' => UserRole::Lecturer->value];
        $page = $filters + ['page' => 2];
        $pageUrl = route('admin.accounts.index', $page);
        $lockUrl = route('admin.accounts.lock', ['account' => $target] + $page);
        $unlockUrl = route('admin.accounts.unlock', ['account' => $target] + $page);

        $this->actingAs($admin)->get(route('admin.accounts.index', $filters))
            ->assertOk()->assertViewHas('accounts', fn ($items) => $items->count() === 20 && $items->total() === 21)
            ->assertSee($pageUrl)->assertDontSeeText($target->email);
        $this->get($pageUrl)->assertOk()->assertSeeText($target->email)->assertSee($lockUrl);

        $this->post($lockUrl)->assertRedirect($pageUrl)->assertSessionHasNoErrors();
        $this->assertTrue($target->refresh()->isLocked());
        $this->get($pageUrl)->assertOk()->assertSeeText($target->email)->assertSee($unlockUrl)->assertSeeText('Đã khóa');
        $this->post($lockUrl)->assertRedirect($pageUrl)->assertSessionHasErrors('account');

        $this->post($unlockUrl)->assertRedirect($pageUrl)->assertSessionHasNoErrors();
        $this->assertFalse($target->refresh()->isLocked());
        $this->get($pageUrl)->assertOk()->assertSee($lockUrl)->assertSeeText('Đang hoạt động');
    }

    public function test_verified_admin_changes_access_without_changing_role_or_lecturer_approval(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $lecturer = User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => now(), 'approved_by_user_id' => $admin->id]);
        $approval = $lecturer->approved_at;
        $oldRememberToken = $lecturer->getRememberToken();

        $this->get(route('admin.accounts.index'))->assertRedirect(route('login'));
        foreach ([UserRole::Student, UserRole::Lecturer, UserRole::SchoolStaff] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'approved_at' => now()]));
            $this->get(route('admin.accounts.index'))->assertForbidden();
            $this->post(route('admin.accounts.lock', $lecturer))->assertForbidden();
            $this->post(route('admin.accounts.unlock', $lecturer))->assertForbidden();
        }

        $this->actingAs(User::factory()->unverified()->create(['role' => UserRole::Admin]))
            ->post(route('admin.accounts.lock', $lecturer))->assertRedirect(route('verification.notice'));

        $this->actingAs($admin)->get(route('admin.accounts.index'))->assertOk()->assertSee($lecturer->email);
        $this->post(route('admin.accounts.lock', $lecturer))->assertSessionHasNoErrors();
        $this->post(route('admin.accounts.lock', $lecturer))->assertSessionHasErrors('account');
        $this->assertTrue($lecturer->refresh()->isLocked());
        $this->assertSame(UserRole::Lecturer, $lecturer->role);
        $this->assertEquals($approval, $lecturer->approved_at);
        $this->assertEquals($admin->id, $lecturer->approved_by_user_id);
        $this->assertEquals($admin->id, $lecturer->accountStatusChangedBy->id);
        $this->assertNotSame($oldRememberToken, $lecturer->getRememberToken());
        $lockedStamp = $lecturer->accountStatusStamp();

        $this->post(route('admin.accounts.unlock', $lecturer))->assertSessionHasNoErrors();
        $this->assertFalse($lecturer->refresh()->isLocked());
        $this->assertNotSame($lockedStamp, $lecturer->accountStatusStamp());
        $this->assertDatabaseHas('users', ['id' => $lecturer->id, 'role' => UserRole::Lecturer->value]);
    }

    public function test_lock_revokes_session_and_remember_token_and_disables_login_until_unlocked(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $student = User::factory()->create(['role' => UserRole::Student]);
        $credentials = ['email' => $student->email, 'password' => 'password', 'remember' => '1'];
        $this->post(route('login.store'), $credentials)->assertRedirect();
        $this->assertAuthenticatedAs($student);
        $rememberToken = $student->refresh()->getRememberToken();

        $this->actingAs($admin)->post(route('admin.accounts.lock', $student))->assertSessionHasNoErrors();
        $this->assertNull(Auth::guard('web')->getProvider()->retrieveByToken($student->id, $rememberToken));
        $this->actingAs($student->fresh())->get(route('student.projects.index'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post(route('login.store'), $credentials)->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($admin)->post(route('admin.accounts.unlock', $student))->assertSessionHasNoErrors();
        $this->actingAs($student->fresh())->get(route('student.projects.index'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post(route('login.store'), $credentials)->assertRedirect();
        $this->assertAuthenticatedAs($student);
        $this->get(route('student.projects.index'))->assertOk();
    }

    public function test_session_created_after_previous_unlock_is_revoked_even_if_lock_and_unlock_are_in_the_same_second(): void
    {
        $this->freezeSecond();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $student = User::factory()->create(['role' => UserRole::Student]);

        $this->actingAs($admin)->post(route('admin.accounts.lock', $student))->assertSessionHasNoErrors();
        $this->post(route('admin.accounts.unlock', $student))->assertSessionHasNoErrors();
        $priorStamp = $student->refresh()->accountStatusStamp();
        $this->post(route('admin.accounts.lock', $student))->assertSessionHasNoErrors();
        $this->post(route('admin.accounts.unlock', $student))->assertSessionHasNoErrors();
        $this->assertNotSame($priorStamp, $student->refresh()->accountStatusStamp());

        $this->actingAs($student)->withSession([EnsureAccountIsActive::SESSION_KEY => $priorStamp])
            ->getJson(route('student.projects.index'))->assertForbidden();
        $this->assertGuest();
    }

    public function test_admin_cannot_lock_their_own_account_and_old_users_are_active_by_default(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->assertTrue($admin->refresh()->is_active);
        $columns = array_column(Schema::getColumns('users'), null, 'name');
        $this->assertFalse($columns['is_active']['nullable']);
        $this->assertTrue($columns['account_status_changed_at']['nullable']);
        $key = collect(Schema::getForeignKeys('users'))->sole(fn ($key) => $key['columns'] === ['account_status_changed_by_user_id']);
        $this->assertSame('users', $key['foreign_table']);
        $this->assertSame('restrict', $key['on_delete']);

        $this->actingAs($admin)->post(route('admin.accounts.lock', $admin))->assertSessionHasErrors('account');
        User::factory()->create(['role' => UserRole::Admin]);
        $this->post(route('admin.accounts.lock', $admin))->assertSessionHasErrors('account');
        $this->assertFalse($admin->refresh()->isLocked());
    }
}
