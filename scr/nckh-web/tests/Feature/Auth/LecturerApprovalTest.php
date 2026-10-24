<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LecturerApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_only_verified_pending_lecturers_and_records_approval(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'approved_at' => null]);
        $pending = User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => null]);
        $unverified = User::factory()->unverified()->create(['role' => UserRole::Lecturer]);
        $approved = User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => now()]);

        $this->actingAs($admin)->get(route('admin.lecturers.pending'))
            ->assertOk()->assertSee($pending->email)
            ->assertDontSee($unverified->email)->assertDontSee($approved->email);

        $this->post(route('admin.lecturers.approve', $pending), [
            'role' => UserRole::Admin->value,
            'approved_at' => '2000-01-01',
            'approved_by_user_id' => $unverified->id,
        ])->assertRedirect(route('admin.lecturers.pending'));

        $pending->refresh();
        $this->assertSame(UserRole::Lecturer, $pending->role);
        $this->assertNotNull($pending->approved_at);
        $this->assertSame($admin->id, $pending->approved_by_user_id);
        $this->get(route('admin.lecturers.pending'))->assertDontSee($pending->email);
        $this->post(route('admin.lecturers.approve', $pending))->assertStatus(409);
    }

    public function test_admin_cannot_approve_unverified_lecturer_or_other_role(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $unverified = User::factory()->unverified()->create(['role' => UserRole::Lecturer]);
        $student = User::factory()->create(['role' => UserRole::Student]);

        $this->actingAs($admin)->post(route('admin.lecturers.approve', $unverified))->assertStatus(409);
        $this->post(route('admin.lecturers.approve', $student))->assertNotFound();
        $this->assertNull($unverified->fresh()->approved_at);
        $this->assertNull($student->fresh()->approved_at);
    }

    public function test_approval_route_requires_verified_admin_role(): void
    {
        $lecturer = User::factory()->create(['role' => UserRole::Lecturer]);
        $this->post(route('admin.lecturers.approve', $lecturer))->assertRedirect(route('login'));

        $student = User::factory()->create(['role' => UserRole::Student]);
        $this->actingAs($student)->post(route('admin.lecturers.approve', $lecturer))->assertForbidden();

        $unverifiedAdmin = User::factory()->unverified()->create(['role' => UserRole::Admin]);
        $this->actingAs($unverifiedAdmin)->post(route('admin.lecturers.approve', $lecturer))
            ->assertRedirect(route('verification.notice'));
        $this->assertNull($lecturer->fresh()->approved_at);
    }

    public function test_deleting_approving_admin_keeps_the_lecturer_approved(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $lecturer = User::factory()->create([
            'role' => UserRole::Lecturer,
            'approved_at' => now(),
            'approved_by_user_id' => $admin->id,
        ]);

        $admin->delete();

        $lecturer->refresh();
        $this->assertNotNull($lecturer->approved_at);
        $this->assertNull($lecturer->approved_by_user_id);
        $this->actingAs($lecturer)->get(route('app.lecturer'))->assertOk();
    }
}
