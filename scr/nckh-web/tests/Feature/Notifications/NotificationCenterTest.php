<?php

namespace Tests\Feature\Notifications;

use App\Enums\InAppNotificationType;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use App\Notifications\InAppEventNotification;
use App\Services\Notifications\InAppNotificationPublisher;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-02 08:00:00', 'Asia/Ho_Chi_Minh'));
    }

    public function test_only_verified_eligible_roles_can_use_the_shared_center(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));

        foreach (UserRole::cases() as $role) {
            $user = $this->user($role);
            $this->actingAs($user)->get(route('notifications.index'))
                ->assertOk()->assertSee('Chưa có thông báo');
            $this->get(route(match ($role) {
                UserRole::Student => 'app.student',
                UserRole::Lecturer => 'app.lecturer',
                UserRole::SchoolStaff => 'app.school-staff',
                UserRole::Admin => 'app.admin',
            }))->assertOk()->assertSee('Thông báo');
        }

        $this->actingAs($this->user(UserRole::Student, false))->get(route('notifications.index'))
            ->assertRedirect(route('verification.notice'));
        $unapproved = User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => null]);
        $this->actingAs($unapproved)->get(route('notifications.index'))->assertForbidden();
        $this->get(route('account.approval-pending'))->assertOk()->assertDontSee('Thông báo gần đây');
        $legacy = User::factory()->create(['role' => null]);
        $this->actingAs($legacy)->get(route('notifications.index'))->assertForbidden();
    }

    public function test_header_shows_only_five_latest_items_and_correct_badge(): void
    {
        $student = $this->user(UserRole::Student);
        $this->actingAs($student)->get(route('app.student'))
            ->assertOk()->assertDontSee('0 chưa đọc');

        for ($i = 1; $i <= 7; $i++) {
            $note = $this->notification($student, InAppNotificationType::ProjectReceived, $i, 100);
            $note->data = array_replace($note->data, ['title' => sprintf('Mục số %02d', $i)]);
            $note->created_at = now()->addMinutes($i);
            $note->save();
        }

        $this->get(route('app.student'))->assertOk()
            ->assertSee('7 chưa đọc')
            ->assertSee('Mục số 07')
            ->assertSee('Mục số 03')
            ->assertDontSee('Mục số 02')
            ->assertDontSee('Mục số 01');
        $this->assertSame(7, $student->unreadNotifications()->count());
    }

    public function test_badge_is_capped_at_99_plus(): void
    {
        $student = $this->user(UserRole::Student);
        for ($i = 1; $i <= 100; $i++) {
            $this->notification($student, InAppNotificationType::ProjectReceived, $i, 100);
        }

        $this->actingAs($student)->get(route('app.student'))->assertOk()->assertSee('99+');
    }

    public function test_index_is_newest_first_paginated_and_scoped_to_current_account(): void
    {
        $a = $this->user(UserRole::SchoolStaff);
        $b = $this->user(UserRole::SchoolStaff);
        for ($i = 1; $i <= 17; $i++) {
            $note = $this->notification($a, InAppNotificationType::ProjectSubmitted, $i, 100);
            $note->data = array_replace($note->data, ['title' => sprintf('Mục số %02d', $i)]);
            $note->created_at = now()->addMinutes($i);
            $note->save();
        }
        $other = $this->notification($b, InAppNotificationType::ProjectSubmitted, 18, 100);
        $other->data = array_replace($other->data, ['title' => 'Chỉ tài khoản B']);
        $other->save();

        $this->actingAs($a)->get(route('notifications.index'))->assertOk()
            ->assertSee('Mục số 17')->assertSee('Mục số 03')
            ->assertDontSee('Mục số 02')->assertDontSee('Chỉ tài khoản B')
            ->assertSee('page=2', false);
        $this->get(route('notifications.index', ['page' => 2]))->assertOk()
            ->assertSee('Mục số 02')->assertSee('Mục số 01')
            ->assertDontSee('Mục số 03');
    }

    public function test_open_marks_read_and_uses_server_side_route_mapping_for_student_staff_and_lecturer(): void
    {
        $student = $this->user(UserRole::Student);
        $staff = $this->user(UserRole::SchoolStaff);
        $lecturer = $this->user(UserRole::Lecturer);
        $project = $this->project($student);
        $studentNote = $this->notification($student, InAppNotificationType::ProjectReceived, 10, $project->id);
        $staffNote = $this->notification($staff, InAppNotificationType::ProjectSubmitted, 11, $project->id);
        $lecturerNote = $this->notification($lecturer, InAppNotificationType::LecturerApproved, $lecturer->id);

        $this->actingAs($student)->post(route('notifications.open', $studentNote->id))
            ->assertRedirect(route('student.projects.show', $project));
        $this->assertNotNull($studentNote->fresh()->read_at);
        $this->actingAs($staff)->post(route('notifications.open', $staffNote->id))
            ->assertRedirect(route('school-staff.projects.show', $project));
        $this->assertNotNull($staffNote->fresh()->read_at);
        $this->actingAs($lecturer)->post(route('notifications.open', $lecturerNote->id))
            ->assertRedirect(route('app.lecturer'));
        $this->assertNotNull($lecturerNote->fresh()->read_at);
        $this->get(route('notifications.open', $lecturerNote->id))->assertStatus(405);
    }

    public function test_read_and_read_all_only_change_the_signed_in_users_notifications(): void
    {
        $a = $this->user(UserRole::Student);
        $b = $this->user(UserRole::Student);
        $first = $this->notification($a, InAppNotificationType::ProjectReceived, 1, 100);
        $second = $this->notification($a, InAppNotificationType::ProjectReceived, 2, 100);
        $foreign = $this->notification($b, InAppNotificationType::ProjectReceived, 3, 100);

        $this->actingAs($a)->post(route('notifications.read', $first->id))
            ->assertRedirect(route('notifications.index'));
        $this->assertNotNull($first->fresh()->read_at);
        $this->assertNull($second->fresh()->read_at);
        $this->post(route('notifications.read-all'))->assertRedirect(route('notifications.index'));
        $this->assertNotNull($second->fresh()->read_at);
        $this->assertNull($foreign->fresh()->read_at);
        $this->assertSame(0, $a->unreadNotifications()->count());
        $this->assertSame(1, $b->unreadNotifications()->count());
    }

    public function test_other_users_notification_id_is_not_readable_or_mutable(): void
    {
        $a = $this->user(UserRole::Student);
        $b = $this->user(UserRole::Student);
        $foreign = $this->notification($b, InAppNotificationType::ProjectReceived, 1, 100);

        $this->actingAs($a)->get(route('notifications.index'))->assertOk()
            ->assertDontSee($foreign->id);
        $this->post(route('notifications.open', $foreign->id))->assertNotFound();
        $this->post(route('notifications.read', $foreign->id))->assertNotFound();
        $this->assertNull($foreign->fresh()->read_at);
    }

    public function test_bad_or_stale_destination_falls_back_safely_without_open_redirect(): void
    {
        $student = $this->user(UserRole::Student);
        $otherStudent = $this->user(UserRole::Student);
        $otherProject = $this->project($otherStudent);
        $foreignProjectNote = $this->notification($student, InAppNotificationType::ProjectReceived, 1, $otherProject->id);
        $this->actingAs($student)->post(route('notifications.open', $foreignProjectNote->id))
            ->assertRedirect(route('notifications.index'));
        $this->get(route('student.projects.show', $otherProject))->assertNotFound();
        $this->assertNotNull($foreignProjectNote->fresh()->read_at);

        $forged = $this->notification($student, InAppNotificationType::ProjectReceived, 2, $otherProject->id);
        $forged->data = array_replace($forged->data, [
            'action' => 'https://outside.example.test',
            'url' => 'https://outside.example.test',
        ]);
        $forged->save();
        $this->post(route('notifications.open', $forged->id))
            ->assertRedirect(route('notifications.index'));
        $this->assertNotNull($forged->fresh()->read_at);
    }

    public function test_notification_content_is_escaped_in_bell_and_index(): void
    {
        $student = $this->user(UserRole::Student);
        $note = $this->notification($student, InAppNotificationType::ProjectReceived, 1, 100);
        $note->data = array_replace($note->data, ['title' => '<script>alert(1)</script>']);
        $note->save();

        $this->actingAs($student)->get(route('app.student'))->assertOk()
            ->assertSee(e('<script>alert(1)</script>'), false)
            ->assertDontSee('<script>', false);
        $this->get(route('notifications.index'))->assertOk()
            ->assertSee(e('<script>alert(1)</script>'), false)
            ->assertDontSee('<script>', false);
    }

    private function user(UserRole $role, bool $verified = true): User
    {
        return ($verified ? User::factory() : User::factory()->unverified())->create([
            'role' => $role,
            'approved_at' => $role === UserRole::Lecturer ? now() : null,
        ]);
    }

    private function project(User $student): Project
    {
        return Project::create([
            'principal_student_id' => $student->id,
            'supervisor_lecturer_id' => $this->user(UserRole::Lecturer)->id,
            'title' => 'Đề tài đích',
            'status' => ProjectStatus::Submitted,
            'submitted_at' => now(),
        ]);
    }

    private function notification(User $recipient, InAppNotificationType $type, int $sourceId, ?int $projectId = null): DatabaseNotification
    {
        return DB::transaction(fn (): DatabaseNotification => app(InAppNotificationPublisher::class)
            ->record($recipient, new InAppEventNotification($type, $sourceId, $projectId)));
    }
}
