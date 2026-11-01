<?php

namespace Tests\Feature\SchoolStaff;

use App\Enums\ProjectStatus;
use App\Enums\ReviewScheduleEventType;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectReviewScheduleEvent;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ProjectReviewScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-02 08:00:00', 'Asia/Ho_Chi_Minh'));
    }

    public function test_staff_schedules_received_project_and_student_sees_the_local_time(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project(ProjectStatus::Received);

        $this->actingAs($staff)->post($this->url($project, 'store'), $this->scheduleData())
            ->assertRedirect(route('school-staff.projects.show', $project));

        $event = ProjectReviewScheduleEvent::sole();
        $this->assertSame(1, $event->version_number);
        $this->assertSame(ReviewScheduleEventType::Scheduled, $event->event_type);
        $this->assertSame($staff->id, $event->recorded_by_user_id);
        $this->assertSame('Phòng họp A', $event->location);
        $this->assertSame('2026-11-03 09:30', $event->scheduled_at->format('Y-m-d H:i'));
        $this->assertSame(ProjectStatus::Received, $project->fresh()->status);
        $this->assertDatabaseCount('project_status_histories', 0);

        $this->get(route('school-staff.projects.show', $project))
            ->assertOk()->assertSee('03/11/2026 09:30')->assertSee('Phòng họp A')
            ->assertSee($staff->name)->assertSee('Lịch sử lập, đổi và hủy lịch');
        $this->actingAs($project->principalStudent)
            ->get(route('student.projects.show', $project))
            ->assertOk()->assertSee('03/11/2026 09:30')->assertSee('Phòng họp A');
    }

    public function test_student_sees_escaped_multiline_note_of_the_current_schedule(): void
    {
        $project = $this->project(ProjectStatus::Received);
        $note = "Mang bản thuyết minh\n<script>alert('x')</script>";
        $this->actingAs($this->user(UserRole::SchoolStaff))
            ->post($this->url($project, 'store'), $this->scheduleData(['note' => $note]))
            ->assertRedirect();

        $this->actingAs($project->principalStudent)
            ->get(route('student.projects.show', $project))
            ->assertOk()
            ->assertSee('Ghi chú từ cán bộ NCKH')
            ->assertSee(e($note), false)
            ->assertDontSee('<script>', false);
    }

    public function test_student_does_not_see_note_label_when_current_schedule_has_no_note(): void
    {
        $project = $this->project(ProjectStatus::Received);
        $this->actingAs($this->user(UserRole::SchoolStaff))
            ->post($this->url($project, 'store'), $this->scheduleData())
            ->assertRedirect();

        $this->actingAs($project->principalStudent)
            ->get(route('student.projects.show', $project))
            ->assertOk()->assertSee('03/11/2026 09:30')
            ->assertDontSee('Ghi chú từ cán bộ NCKH');
    }

    public function test_student_does_not_see_old_note_after_reschedule_or_cancellation(): void
    {
        $project = $this->project(ProjectStatus::Received);
        $this->actingAs($this->user(UserRole::SchoolStaff))
            ->post($this->url($project, 'store'), $this->scheduleData(['note' => 'Mang tài liệu ban đầu']))
            ->assertRedirect();
        $this->post($this->url($project, 'reschedule'), $this->scheduleData([
            'expected_version' => 1,
            'scheduled_at' => '2026-11-04T14:00',
            'note' => 'Lý do đổi lịch nội bộ',
        ]))->assertRedirect();

        $this->actingAs($project->principalStudent)
            ->get(route('student.projects.show', $project))
            ->assertOk()->assertSee('04/11/2026 14:00')
            ->assertDontSee('Mang tài liệu ban đầu')
            ->assertDontSee('Lý do đổi lịch nội bộ')
            ->assertDontSee('Ghi chú từ cán bộ NCKH');

        $this->actingAs($this->user(UserRole::SchoolStaff))
            ->post($this->url($project, 'cancel'), [
                'expected_version' => 2,
                'note' => 'Hủy để sắp xếp lại',
            ])->assertRedirect();

        $this->actingAs($project->principalStudent)
            ->get(route('student.projects.show', $project))
            ->assertOk()->assertSee('Lịch đã hủy')
            ->assertDontSee('Mang tài liệu ban đầu')
            ->assertDontSee('Ghi chú từ cán bộ NCKH');
    }

    public function test_only_received_projects_can_be_scheduled(): void
    {
        $this->actingAs($this->user(UserRole::SchoolStaff));

        foreach ([ProjectStatus::Submitted, ProjectStatus::SupplementationRequested] as $status) {
            $project = $this->project($status);
            $this->get(route('school-staff.projects.show', $project))
                ->assertOk()->assertSee('Cần tiếp nhận hồ sơ trước khi lập lịch thẩm định.')
                ->assertDontSee('Lập lịch thẩm định</button>', false);
            $this->post($this->url($project, 'store'), $this->scheduleData())
                ->assertSessionHasErrors('review_schedule');
        }

        $this->assertDatabaseCount('project_review_schedule_events', 0);
    }

    public function test_date_location_and_reason_validation_rejects_bad_input(): void
    {
        $project = $this->project(ProjectStatus::Received);
        $this->actingAs($this->user(UserRole::SchoolStaff));

        $this->post($this->url($project, 'store'), $this->scheduleData(['scheduled_at' => '2026-11-01T09:30']))
            ->assertSessionHasErrors('scheduled_at');
        $this->post($this->url($project, 'store'), $this->scheduleData(['location' => '   ']))
            ->assertSessionHasErrors('location');
        $this->post($this->url($project, 'store'), $this->scheduleData(['scheduled_at' => 'bad date']))
            ->assertSessionHasErrors('scheduled_at');
        $this->assertDatabaseCount('project_review_schedule_events', 0);

        $this->post($this->url($project, 'store'), $this->scheduleData())->assertRedirect();
        $this->post($this->url($project, 'reschedule'), $this->scheduleData(['expected_version' => 1, 'note' => '   ']))
            ->assertSessionHasErrors('note');
        $this->post($this->url($project, 'cancel'), ['expected_version' => 1, 'note' => '   '])
            ->assertSessionHasErrors('note');
        $this->assertDatabaseCount('project_review_schedule_events', 1);
    }

    public function test_reschedule_and_cancel_append_history_without_changing_project_status(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project(ProjectStatus::Received);
        $this->actingAs($staff)->post($this->url($project, 'store'), $this->scheduleData());

        $this->post($this->url($project, 'reschedule'), $this->scheduleData([
            'expected_version' => 1,
            'scheduled_at' => '2026-11-04T14:00',
            'location' => '  Hội trường B  ',
            'note' => '  Điều chỉnh lịch họp  ',
        ]))->assertRedirect();
        $this->assertDatabaseHas('project_review_schedule_events', [
            'project_id' => $project->id,
            'version_number' => 2,
            'event_type' => ReviewScheduleEventType::Rescheduled->value,
            'location' => 'Hội trường B',
            'note' => 'Điều chỉnh lịch họp',
        ]);

        $this->post($this->url($project, 'cancel'), [
            'expected_version' => 2,
            'note' => '  Không thể tổ chức buổi họp  ',
        ])->assertRedirect();

        $this->assertDatabaseHas('project_review_schedule_events', [
            'project_id' => $project->id,
            'version_number' => 3,
            'event_type' => ReviewScheduleEventType::Cancelled->value,
            'scheduled_at' => null,
            'location' => null,
            'note' => 'Không thể tổ chức buổi họp',
        ]);
        $this->assertDatabaseCount('project_review_schedule_events', 3);
        $this->assertSame(ProjectStatus::Received, $project->fresh()->status);
        $this->assertDatabaseCount('project_status_histories', 0);
        $this->get(route('school-staff.projects.show', $project))
            ->assertOk()->assertSee('Lịch đã hủy')->assertSee('Điều chỉnh lịch họp')
            ->assertSee('Không thể tổ chức buổi họp')
            ->assertSee('Lập lịch thẩm định')
            ->assertSee('Thay đổi lịch thẩm định')
            ->assertSee('Hủy lịch thẩm định')
            ->assertSee('Lý do đổi lịch:')
            ->assertSee('Lý do hủy lịch:')
            ->assertDontSee('Phiên bản 1')
            ->assertDontSee('Phiên bản 2')
            ->assertDontSee('Phiên bản 3');
        $this->actingAs($project->principalStudent)->get(route('student.projects.show', $project))
            ->assertOk()->assertSee('Lịch đã hủy')->assertDontSee('Hội trường B');
    }

    public function test_cancelled_schedule_can_be_recreated_with_next_version(): void
    {
        $project = $this->project(ProjectStatus::Received);
        $this->actingAs($this->user(UserRole::SchoolStaff));
        $this->post($this->url($project, 'store'), $this->scheduleData());
        $this->post($this->url($project, 'cancel'), ['expected_version' => 1, 'note' => 'Đổi kế hoạch']);
        $this->post($this->url($project, 'store'), $this->scheduleData([
            'expected_version' => 2,
            'scheduled_at' => '2026-11-05T10:00',
        ]))->assertRedirect();

        $this->assertDatabaseHas('project_review_schedule_events', [
            'project_id' => $project->id,
            'version_number' => 3,
            'event_type' => ReviewScheduleEventType::Scheduled->value,
        ]);
        $this->get(route('school-staff.projects.show', $project))
            ->assertOk()->assertSee('05/11/2026 10:00')->assertSee('Đang có lịch');
    }

    public function test_invalid_transitions_and_old_versions_do_not_append_events(): void
    {
        $project = $this->project(ProjectStatus::Received);
        $this->actingAs($this->user(UserRole::SchoolStaff));

        $this->post($this->url($project, 'reschedule'), $this->scheduleData(['note' => 'Đổi lịch']))
            ->assertSessionHasErrors('review_schedule');
        $this->post($this->url($project, 'cancel'), ['expected_version' => 0, 'note' => 'Hủy lịch'])
            ->assertSessionHasErrors('review_schedule');
        $this->post($this->url($project, 'store'), $this->scheduleData());

        $this->post($this->url($project, 'store'), $this->scheduleData(['expected_version' => 1]))
            ->assertSessionHasErrors('review_schedule');
        $this->post($this->url($project, 'reschedule'), $this->scheduleData([
            'expected_version' => 1,
            'note' => 'Chuyển lịch',
        ]))->assertRedirect();
        $this->post($this->url($project, 'cancel'), ['expected_version' => 1, 'note' => 'Màn hình cũ'])
            ->assertSessionHasErrors('review_schedule');
        $this->post($this->url($project, 'store'), $this->scheduleData(['expected_version' => 0]))
            ->assertSessionHasErrors('review_schedule');

        $this->assertDatabaseCount('project_review_schedule_events', 2);
        $this->assertSame(2, ProjectReviewScheduleEvent::max('version_number'));
    }

    public function test_old_create_form_cannot_recreate_after_a_cancel_from_another_staff_member(): void
    {
        $project = $this->project(ProjectStatus::Received);
        $staffA = $this->user(UserRole::SchoolStaff);
        $staffB = $this->user(UserRole::SchoolStaff);

        $this->actingAs($staffA)->post($this->url($project, 'store'), $this->scheduleData());
        $this->post($this->url($project, 'cancel'), ['expected_version' => 1, 'note' => 'Hủy']);
        $this->actingAs($staffB)->post($this->url($project, 'store'), $this->scheduleData(['expected_version' => 0]))
            ->assertSessionHasErrors('review_schedule');
        $this->post($this->url($project, 'store'), $this->scheduleData(['expected_version' => 2]))
            ->assertRedirect();

        $this->assertDatabaseCount('project_review_schedule_events', 3);
    }

    public function test_two_staff_members_cannot_apply_changes_from_the_same_old_version(): void
    {
        $project = $this->project(ProjectStatus::Received);
        $staffA = $this->user(UserRole::SchoolStaff);
        $staffB = $this->user(UserRole::SchoolStaff);
        $this->actingAs($staffA)->post($this->url($project, 'store'), $this->scheduleData());

        $this->actingAs($staffA)->post($this->url($project, 'reschedule'), $this->scheduleData([
            'expected_version' => 1,
            'scheduled_at' => '2026-11-04T14:00',
            'note' => 'Đổi lịch lần đầu',
        ]))->assertRedirect();
        $this->actingAs($staffB)->post($this->url($project, 'cancel'), [
            'expected_version' => 1,
            'note' => 'Yêu cầu từ màn hình cũ',
        ])->assertSessionHasErrors('review_schedule');

        $this->assertDatabaseCount('project_review_schedule_events', 2);
        $this->assertSame(ReviewScheduleEventType::Rescheduled, ProjectReviewScheduleEvent::orderByDesc('version_number')->first()->event_type);
    }

    public function test_system_fields_cannot_be_supplied_by_the_client(): void
    {
        $project = $this->project(ProjectStatus::Received);
        $this->actingAs($this->user(UserRole::SchoolStaff));
        foreach (['event_type' => 'cancelled', 'version_number' => 20, 'recorded_by_user_id' => 999, 'project_id' => 999] as $field => $value) {
            $this->post($this->url($project, 'store'), $this->scheduleData([$field => $value]))
                ->assertSessionHasErrors($field);
        }
        $this->assertDatabaseCount('project_review_schedule_events', 0);
    }

    public function test_routes_require_verified_staff_and_students_only_see_their_own_schedule(): void
    {
        $project = $this->project(ProjectStatus::Received);
        $other = $this->project(ProjectStatus::Received);
        $staff = $this->user(UserRole::SchoolStaff);
        $this->actingAs($staff)->post($this->url($project, 'store'), $this->scheduleData());

        $student = $project->principalStudent;
        $this->actingAs($student)->get(route('student.projects.show', $project))
            ->assertOk()->assertSee('03/11/2026 09:30');
        $this->get(route('student.projects.show', $other))->assertNotFound();

        $urls = [
            ['store', $this->scheduleData()],
            ['reschedule', $this->scheduleData(['expected_version' => 1, 'note' => 'Đổi'])],
            ['cancel', ['expected_version' => 1, 'note' => 'Hủy']],
        ];
        auth()->logout();
        foreach ($urls as [$action, $data]) {
            $this->post($this->url($project, $action), $data)->assertRedirect(route('login'));
        }
        foreach ([UserRole::Student, UserRole::Lecturer, UserRole::Admin] as $role) {
            $this->actingAs($this->user($role));
            foreach ($urls as [$action, $data]) {
                $this->post($this->url($project, $action), $data)->assertForbidden();
            }
        }

        $this->actingAs($this->user(UserRole::SchoolStaff, verified: false));
        foreach ($urls as [$action, $data]) {
            $this->post($this->url($project, $action), $data)
                ->assertRedirect(route('verification.notice'));
        }
        $this->assertDatabaseCount('project_review_schedule_events', 1);
    }

    public function test_failed_event_insert_rolls_back_without_changing_project(): void
    {
        $project = $this->project(ProjectStatus::Received);
        ProjectReviewScheduleEvent::creating(function (): void {
            throw new RuntimeException('Simulated event failure');
        });

        try {
            $this->withoutExceptionHandling()->actingAs($this->user(UserRole::SchoolStaff))
                ->post($this->url($project, 'store'), $this->scheduleData());
            $this->fail('Expected a simulated event failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated event failure', $exception->getMessage());
        } finally {
            ProjectReviewScheduleEvent::flushEventListeners();
        }

        $this->assertDatabaseCount('project_review_schedule_events', 0);
        $this->assertSame(ProjectStatus::Received, $project->fresh()->status);
    }

    private function url(Project $project, string $action): string
    {
        return route('school-staff.projects.review-schedule.'.$action, $project);
    }

    private function scheduleData(array $overrides = []): array
    {
        return array_replace([
            'expected_version' => 0,
            'scheduled_at' => '2026-11-03T09:30',
            'location' => 'Phòng họp A',
            'note' => null,
        ], $overrides);
    }

    private function user(UserRole $role, bool $verified = true): User
    {
        return ($verified ? User::factory() : User::factory()->unverified())->create([
            'role' => $role,
            'approved_at' => $role === UserRole::Lecturer ? now() : null,
        ]);
    }

    private function project(ProjectStatus $status): Project
    {
        return Project::create([
            'principal_student_id' => $this->user(UserRole::Student)->id,
            'supervisor_lecturer_id' => $this->user(UserRole::Lecturer)->id,
            'title' => 'Đề tài kiểm thử lịch thẩm định',
            'status' => $status,
            'submitted_at' => now(),
        ]);
    }
}
