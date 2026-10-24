<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_internal_command_rejects_public_registration_roles(): void
    {
        $this->artisan('user:provision', ['role' => UserRole::Student->value])
            ->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_internal_command_creates_unverified_admin_without_approval_timestamp(): void
    {
        Notification::fake();

        $this->artisan('user:provision', [
            'role' => UserRole::Admin->value,
            '--name' => 'Quản trị kiểm thử',
            '--email' => '  ADMIN@TVU.EDU.VN  ',
        ])->expectsQuestion('Mật khẩu', 'password123')->assertSuccessful();

        $user = User::where('email', 'admin@tvu.edu.vn')->firstOrFail();
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertNull($user->approved_at);
        $this->assertNull($user->approved_by_user_id);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_internal_command_can_create_school_staff_without_approval_timestamp(): void
    {
        Notification::fake();

        $this->artisan('user:provision', [
            'role' => UserRole::SchoolStaff->value,
            '--name' => 'Cán bộ kiểm thử',
            '--email' => 'staff@tvu.edu.vn',
        ])->expectsQuestion('Mật khẩu', 'password123')->assertSuccessful();

        $user = User::where('email', 'staff@tvu.edu.vn')->firstOrFail();
        $this->assertSame(UserRole::SchoolStaff, $user->role);
        $this->assertNull($user->approved_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }
}
