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
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class NotificationDispatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo(CarbonImmutable::parse('2026-11-02 08:00:00', 'Asia/Ho_Chi_Minh'));
    }

    public function test_new_submission_notifies_only_verified_staff_after_complete_submission(): void
    {
        $student = $this->user(UserRole::Student);
        $lecturer = $this->user(UserRole::Lecturer);
        $staffA = $this->user(UserRole::SchoolStaff);
        $staffB = $this->user(UserRole::SchoolStaff);
        $this->user(UserRole::SchoolStaff, false);
        $member = $this->user(UserRole::Student);

        $this->actingAs($student)->post(route('student.projects.store'), [
            'title' => 'Đề tài kiểm thử',
            'supervisor_lecturer_id' => $lecturer->id,
            'members' => [['name' => $member->name, 'email' => $member->email]],
            'product_classifications' => [['type' => 'software']],
            'proposal_file' => $this->file(),
        ])->assertRedirect();

        $project = Project::sole();
        $this->assertDatabaseCount('project_documents', 1);
        $this->assertDatabaseCount('project_members', 1);
        $this->assertDatabaseCount('notifications', 2);
        $this->assertSame(1, $staffA->notifications()->count());
        $this->assertSame(1, $staffB->notifications()->count());
        $this->assertSame(0, $student->notifications()->count());
        $this->assertSame(0, $lecturer->notifications()->count());
        $this->assertSame(0, $member->notifications()->count());
        $note = $staffA->notifications()->firstOrFail();
        $this->assertSame(InAppNotificationType::ProjectSubmitted->value, $note->type);
        $this->assertSame($project->id, $note->data['project_id']);
        $this->assertSame('staff_project', $note->data['action']);
        $this->assertSame($project->id, $note->data['source_event_id']);
        $this->assertArrayNotHasKey('stored_path', $note->data);
    }

    public function test_invalid_submission_and_missing_staff_do_not_create_spurious_notifications(): void
    {
        $student = $this->user(UserRole::Student);
        $lecturer = $this->user(UserRole::Lecturer);
        $this->user(UserRole::SchoolStaff, false);

        $this->actingAs($student)->post(route('student.projects.store'), [
            'title' => '', 'supervisor_lecturer_id' => $lecturer->id, 'proposal_file' => $this->file(),
        ])->assertSessionHasErrors('title');
        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('notifications', 0);

        $this->post(route('student.projects.store'), [
            'title' => 'Đề tài hợp lệ', 'supervisor_lecturer_id' => $lecturer->id, 'proposal_file' => $this->file(),
            'product_classifications' => [['type' => 'software']],
        ])->assertRedirect();
        $this->assertDatabaseCount('projects', 1);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_supplementation_and_reception_notify_only_the_principal_and_reject_repeats(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $student = $this->user(UserRole::Student);
        $other = $this->user(UserRole::Student);
        $project = $this->project(ProjectStatus::Submitted, $student);

        $this->actingAs($staff)->post(route('school-staff.projects.supplementation-requests.store', $project), [
            'note' => 'Nội dung chỉ có trong hồ sơ',
        ])->assertRedirect();
        $this->assertSame(InAppNotificationType::SupplementationRequested->value, $student->notifications()->firstOrFail()->type);
        $this->assertStringNotContainsString('Nội dung chỉ có trong hồ sơ', json_encode($student->notifications()->first()->data));
        $this->post(route('school-staff.projects.supplementation-requests.store', $project), ['note' => 'Lặp'])->assertStatus(409);
        $this->assertSame(1, $student->notifications()->count());
        $this->assertSame(0, $other->notifications()->count());

        $second = $this->project(ProjectStatus::Submitted, $student);
        $this->post(route('school-staff.projects.receive', $second))->assertRedirect();
        $this->post(route('school-staff.projects.receive', $second))->assertStatus(409);
        $this->assertSame(2, $student->notifications()->count());
        $this->assertSame(InAppNotificationType::ProjectReceived->value, $student->notifications()->first()->type);
    }

    public function test_revision_notifies_verified_staff_once_and_preserves_private_file(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $unverified = $this->user(UserRole::SchoolStaff, false);
        $student = $this->user(UserRole::Student);
        $project = $this->project(ProjectStatus::Submitted, $student);
        $this->actingAs($staff)->post(route('school-staff.projects.supplementation-requests.store', $project), ['note' => 'Bổ sung'])->assertRedirect();

        $this->actingAs($student)->post(route('student.projects.revisions.store', $project), [
            'proposal_file' => $this->file(),
        ])->assertRedirect();
        $this->post(route('student.projects.revisions.store', $project), ['proposal_file' => $this->file()])->assertStatus(409);

        $this->assertSame(1, $staff->notifications()->count());
        $this->assertSame(0, $unverified->notifications()->count());
        $this->assertSame(InAppNotificationType::ProjectRevisionSubmitted->value, $staff->notifications()->first()->type);
        $document = $project->documents()->firstOrFail();
        Storage::disk('local')->assertExists($document->stored_path);
    }

    public function test_each_valid_schedule_event_has_a_distinct_notification_and_internal_reasons_are_not_copied(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $student = $this->user(UserRole::Student);
        $project = $this->project(ProjectStatus::Received, $student);
        $this->actingAs($staff);

        $this->post($this->scheduleRoute($project, 'store'), $this->scheduleData(0))->assertRedirect();
        $this->post($this->scheduleRoute($project, 'reschedule'), $this->scheduleData(1, [
            'scheduled_at' => '2026-11-04T10:00', 'note' => 'Lý do nội bộ một',
        ]))->assertRedirect();
        $this->post($this->scheduleRoute($project, 'reschedule'), $this->scheduleData(2, [
            'scheduled_at' => '2026-11-05T10:00', 'note' => 'Lý do nội bộ hai',
        ]))->assertRedirect();
        $this->post($this->scheduleRoute($project, 'cancel'), ['expected_version' => 3, 'note' => 'Lý do hủy nội bộ'])->assertRedirect();
        $this->post($this->scheduleRoute($project, 'store'), $this->scheduleData(4, [
            'scheduled_at' => '2026-11-06T10:00',
        ]))->assertRedirect();
        $this->post($this->scheduleRoute($project, 'reschedule'), $this->scheduleData(2, [
            'scheduled_at' => '2026-11-07T10:00', 'note' => 'Request cũ',
        ]))->assertSessionHasErrors('review_schedule');

        $this->assertSame(5, $student->notifications()->count());
        $this->assertEqualsCanonicalizing([
            InAppNotificationType::ReviewScheduled->value,
            InAppNotificationType::ReviewRescheduled->value,
            InAppNotificationType::ReviewRescheduled->value,
            InAppNotificationType::ReviewCancelled->value,
            InAppNotificationType::ReviewScheduled->value,
        ], $student->notifications()->pluck('type')->all());
        foreach ($student->notifications as $notification) {
            $payload = json_encode($notification->data);
            $this->assertStringNotContainsString('nội bộ', $payload);
            $this->assertArrayNotHasKey('stored_path', $notification->data);
        }
    }

    public function test_admin_approval_notifies_only_the_approved_verified_lecturer(): void
    {
        $admin = $this->user(UserRole::Admin);
        $lecturer = User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => null]);
        $unverified = $this->user(UserRole::Lecturer, false);
        $this->actingAs($admin)->post(route('admin.lecturers.approve', $unverified))->assertStatus(409);
        $this->post(route('admin.lecturers.approve', $lecturer))->assertRedirect();
        $this->post(route('admin.lecturers.approve', $lecturer))->assertStatus(409);

        $this->assertNotNull($lecturer->fresh()->approved_at);
        $this->assertSame(1, $lecturer->notifications()->count());
        $this->assertSame(InAppNotificationType::LecturerApproved->value, $lecturer->notifications()->first()->type);
        $this->assertSame(0, $unverified->notifications()->count());
        $this->assertSame(0, $admin->notifications()->count());
    }

    public function test_same_source_recipient_is_idempotent_but_new_source_and_other_recipient_are_distinct(): void
    {
        $a = $this->user(UserRole::SchoolStaff);
        $b = $this->user(UserRole::SchoolStaff);
        $publisher = app(InAppNotificationPublisher::class);

        DB::transaction(function () use ($publisher, $a, $b): void {
            $event = new InAppEventNotification(InAppNotificationType::ProjectSubmitted, 500, 10);
            $publisher->record($a, $event);
            $publisher->record($a, $event);
            $publisher->record($b, $event);
            $publisher->record($a, new InAppEventNotification(InAppNotificationType::ProjectSubmitted, 501, 10));
        });

        $this->assertSame(2, $a->notifications()->count());
        $this->assertSame(1, $b->notifications()->count());
        $this->assertDatabaseCount('notifications', 3);
        $this->assertCount(3, DatabaseNotification::pluck('id')->unique());
    }

    public function test_notification_write_failure_rolls_back_submission_and_removes_private_file(): void
    {
        $student = $this->user(UserRole::Student);
        $lecturer = $this->user(UserRole::Lecturer);
        $this->user(UserRole::SchoolStaff);
        DatabaseNotification::creating(fn () => throw new RuntimeException('Simulated notification write failure'));

        try {
            $this->withoutExceptionHandling()->actingAs($student)->post(route('student.projects.store'), [
                'title' => 'Đề tài thất bại', 'supervisor_lecturer_id' => $lecturer->id, 'proposal_file' => $this->file(),
                'product_classifications' => [['type' => 'software']],
            ]);
            $this->fail('Expected a notification write failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated notification write failure', $exception->getMessage());
        } finally {
            DatabaseNotification::flushEventListeners();
        }

        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('project_documents', 0);
        $this->assertDatabaseCount('project_status_histories', 0);
        $this->assertDatabaseCount('notifications', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('projects'));
    }

    public function test_notification_write_failure_rolls_back_reception_and_lecturer_approval(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project(ProjectStatus::Submitted);
        $admin = $this->user(UserRole::Admin);
        $lecturer = User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => null]);
        DatabaseNotification::creating(fn () => throw new RuntimeException('Simulated notification write failure'));

        try {
            foreach ([
                fn () => $this->actingAs($staff)->post(route('school-staff.projects.receive', $project)),
                fn () => $this->actingAs($admin)->post(route('admin.lecturers.approve', $lecturer)),
            ] as $operation) {
                try {
                    $this->withoutExceptionHandling();
                    $operation();
                    $this->fail('Expected a notification write failure.');
                } catch (RuntimeException $exception) {
                    $this->assertSame('Simulated notification write failure', $exception->getMessage());
                }
            }
        } finally {
            DatabaseNotification::flushEventListeners();
        }

        $this->assertSame(ProjectStatus::Submitted, $project->fresh()->status);
        $this->assertDatabaseCount('project_status_histories', 0);
        $this->assertNull($lecturer->fresh()->approved_at);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_notification_write_failure_rolls_back_revision_and_cleans_its_private_file(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $student = $this->user(UserRole::Student);
        $project = $this->project(ProjectStatus::Submitted, $student);
        $this->actingAs($staff)->post(route('school-staff.projects.supplementation-requests.store', $project), [
            'note' => 'Cần bổ sung',
        ])->assertRedirect();
        DatabaseNotification::creating(fn () => throw new RuntimeException('Simulated notification write failure'));

        try {
            $this->withoutExceptionHandling()->actingAs($student)->post(route('student.projects.revisions.store', $project), [
                'proposal_file' => $this->file(),
            ]);
            $this->fail('Expected a notification write failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated notification write failure', $exception->getMessage());
        } finally {
            DatabaseNotification::flushEventListeners();
        }

        $this->assertSame(ProjectStatus::SupplementationRequested, $project->fresh()->status);
        $this->assertDatabaseCount('project_documents', 0);
        $this->assertDatabaseCount('project_status_histories', 1);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame(0, $staff->notifications()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('projects'));
    }

    public function test_notification_write_failure_rolls_back_supplementation_and_schedule_events(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $submitted = $this->project(ProjectStatus::Submitted);
        $received = $this->project(ProjectStatus::Received);
        DatabaseNotification::creating(fn () => throw new RuntimeException('Simulated notification write failure'));

        try {
            foreach ([
                fn () => $this->actingAs($staff)->post(route('school-staff.projects.supplementation-requests.store', $submitted), ['note' => 'Bổ sung']),
                fn () => $this->actingAs($staff)->post($this->scheduleRoute($received, 'store'), $this->scheduleData(0)),
            ] as $operation) {
                try {
                    $this->withoutExceptionHandling();
                    $operation();
                    $this->fail('Expected a notification write failure.');
                } catch (RuntimeException $exception) {
                    $this->assertSame('Simulated notification write failure', $exception->getMessage());
                }
            }
        } finally {
            DatabaseNotification::flushEventListeners();
        }

        $this->assertSame(ProjectStatus::Submitted, $submitted->fresh()->status);
        $this->assertDatabaseCount('project_revision_requests', 0);
        $this->assertDatabaseCount('project_status_histories', 0);
        $this->assertDatabaseCount('project_review_schedule_events', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_outer_transaction_rollback_removes_notification(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $publisher = app(InAppNotificationPublisher::class);

        try {
            DB::transaction(function () use ($staff, $publisher): void {
                $publisher->record($staff, new InAppEventNotification(InAppNotificationType::ProjectSubmitted, 900, 10));
                throw new RuntimeException('Rollback outer transaction');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('Rollback outer transaction', $exception->getMessage());
        }

        $this->assertDatabaseCount('notifications', 0);
    }

    private function user(UserRole $role, bool $verified = true): User
    {
        return ($verified ? User::factory() : User::factory()->unverified())->create([
            'role' => $role,
            'approved_at' => $role === UserRole::Lecturer ? now() : null,
        ]);
    }

    private function project(ProjectStatus $status, ?User $student = null): Project
    {
        $student ??= $this->user(UserRole::Student);

        return Project::create([
            'principal_student_id' => $student->id,
            'supervisor_lecturer_id' => $this->user(UserRole::Lecturer)->id,
            'title' => 'Đề tài thông báo',
            'status' => $status,
            'submitted_at' => now(),
        ]);
    }

    private function file(): UploadedFile
    {
        return UploadedFile::fake()->create('thuyet-minh.pdf', 100, 'application/pdf');
    }

    private function scheduleRoute(Project $project, string $action): string
    {
        return route('school-staff.projects.review-schedule.'.$action, $project);
    }

    private function scheduleData(int $version, array $overrides = []): array
    {
        return array_replace([
            'expected_version' => $version,
            'scheduled_at' => '2026-11-03T09:30',
            'location' => 'Phòng họp A',
            'note' => null,
        ], $overrides);
    }
}
