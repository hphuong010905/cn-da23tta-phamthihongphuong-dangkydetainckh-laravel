<?php

namespace Tests\Feature\SchoolStaff;

use App\Enums\InAppNotificationType;
use App\Enums\ProjectStatus;
use App\Enums\ReviewOutcome;
use App\Enums\ReviewScheduleEventType;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectReviewResult;
use App\Models\ProjectReviewResultPublication;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use RuntimeException;
use Tests\TestCase;

class ProjectReviewResultTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-02 08:00:00', 'Asia/Ho_Chi_Minh'));
    }

    public function test_staff_records_first_result_after_the_schedule_and_keeps_it_private(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project();

        $this->actingAs($staff)->post($this->storeUrl($project), $this->data())->assertRedirect();

        $result = ProjectReviewResult::sole();
        $this->assertSame(1, $result->version_number);
        $this->assertSame(ReviewOutcome::Passed, $result->outcome);
        $this->assertSame($staff->id, $result->recorded_by_user_id);
        $this->assertNull($result->correction_reason);
        $this->assertSame(ProjectStatus::Received, $project->fresh()->status);
        $this->assertDatabaseCount('project_review_result_publications', 0);
        $this->assertDatabaseCount('notifications', 0);
        $this->get(route('school-staff.projects.show', $project))->assertOk()->assertSee('Kết quả nội bộ');
        $this->actingAs($project->principalStudent)->get(route('student.projects.show', $project))
            ->assertOk()->assertSee('Chưa có kết quả thẩm định được công bố')
            ->assertDontSee('Kết luận riêng tư')->assertDontSee('Căn cứ nội bộ');
    }

    public function test_cancelled_schedule_blocks_a_new_result(): void
    {
        $project = $this->project();
        $project->reviewScheduleEvents()->create([
            'version_number' => 2,
            'event_type' => ReviewScheduleEventType::Cancelled,
            'note' => 'Lịch website đã hủy',
            'recorded_by_user_id' => $this->user(UserRole::SchoolStaff)->id,
            'created_at' => now(),
        ]);

        $this->actingAs($this->user(UserRole::SchoolStaff))->post($this->storeUrl($project), $this->data())
            ->assertSessionHasErrors('review_result');
        $this->assertDatabaseCount('project_review_results', 0);
    }

    public function test_missing_schedule_and_direct_post_before_the_scheduled_time_are_blocked(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project();
        $project->reviewScheduleEvents()->delete();
        $this->actingAs($staff)->post($this->storeUrl($project), $this->data())
            ->assertSessionHasErrors('review_result');
        $this->get(route('school-staff.projects.show', $project))
            ->assertOk()->assertSee('Chưa có lịch thẩm định')
            ->assertDontSee('id="result-create-form"', false);

        $project->reviewScheduleEvents()->create([
            'version_number' => 1,
            'event_type' => ReviewScheduleEventType::Scheduled,
            'scheduled_at' => '2026-11-02 09:00:00',
            'location' => 'Phòng B',
            'recorded_by_user_id' => $staff->id,
            'created_at' => now(),
        ]);
        $this->get(route('school-staff.projects.show', $project))
            ->assertOk()->assertSee('02/11/2026 09:00')
            ->assertDontSee('id="result-create-form"', false);
        $this->post($this->storeUrl($project), $this->data())->assertSessionHasErrors('review_result');
        $this->assertDatabaseCount('project_review_results', 0);
    }

    public function test_recording_opens_at_the_exact_rescheduled_time_and_uses_the_new_date(): void
    {
        $project = $this->project();
        $project->reviewScheduleEvents()->create([
            'version_number' => 2,
            'event_type' => ReviewScheduleEventType::Rescheduled,
            'scheduled_at' => '2026-11-03 09:00:00',
            'location' => 'Phòng mới',
            'note' => 'Lý do đổi lịch',
            'recorded_by_user_id' => $this->user(UserRole::SchoolStaff)->id,
            'created_at' => now(),
        ]);
        $this->actingAs($this->user(UserRole::SchoolStaff));
        $this->post($this->storeUrl($project), $this->data())->assertSessionHasErrors('review_result');

        $this->travelTo(CarbonImmutable::parse('2026-11-03 09:00:00', 'Asia/Ho_Chi_Minh'));
        $this->post($this->storeUrl($project), $this->data())->assertSessionHasErrors('reviewed_on');
        $this->get(route('school-staff.projects.show', $project))
            ->assertOk()->assertSee('id="result-create-form"', false);
        $this->post($this->storeUrl($project), $this->data(['reviewed_on' => '2026-11-03']))
            ->assertRedirect();
        $this->assertDatabaseCount('project_review_results', 1);
    }

    public function test_multiple_reschedules_use_only_the_latest_time_for_the_first_result(): void
    {
        $project = $this->project();
        $staff = $this->user(UserRole::SchoolStaff);
        foreach ([2 => '2026-11-03 09:00:00', 3 => '2026-11-04 10:00:00'] as $version => $time) {
            $project->reviewScheduleEvents()->create([
                'version_number' => $version,
                'event_type' => ReviewScheduleEventType::Rescheduled,
                'scheduled_at' => $time,
                'location' => 'Phòng mới',
                'note' => 'Đổi lịch',
                'recorded_by_user_id' => $staff->id,
                'created_at' => now(),
            ]);
        }

        $this->actingAs($staff);
        $this->travelTo(CarbonImmutable::parse('2026-11-03 09:00:00', 'Asia/Ho_Chi_Minh'));
        $this->post($this->storeUrl($project), $this->data(['reviewed_on' => '2026-11-03']))
            ->assertSessionHasErrors('review_result');
        $this->assertDatabaseCount('project_review_results', 0);

        $this->travelTo(CarbonImmutable::parse('2026-11-04 10:00:00', 'Asia/Ho_Chi_Minh'));
        $this->post($this->storeUrl($project), $this->data(['reviewed_on' => '2026-11-04']))
            ->assertRedirect();
        $this->assertDatabaseCount('project_review_results', 1);
    }

    public function test_meeting_confirmation_is_required_and_existing_published_result_survives_later_cancellation(): void
    {
        $project = $this->project();
        $this->actingAs($this->user(UserRole::SchoolStaff));
        $this->post($this->storeUrl($project), $this->data(['meeting_completed_confirmation' => null]))
            ->assertSessionHasErrors('meeting_completed_confirmation');
        $this->assertDatabaseCount('project_review_results', 0);
        $this->post($this->storeUrl($project), $this->data())->assertRedirect();
        $result = ProjectReviewResult::sole();
        $this->post($this->publishUrl($project, $result), ['expected_version' => 1, 'confirm_publication' => 1])->assertRedirect();
        $project->reviewScheduleEvents()->create([
            'version_number' => 2,
            'event_type' => ReviewScheduleEventType::Cancelled,
            'note' => 'Hủy sau khi đã công bố',
            'recorded_by_user_id' => auth()->id(),
            'created_at' => now(),
        ]);
        $this->assertDatabaseCount('project_review_results', 1);
        $this->assertDatabaseCount('project_review_result_publications', 1);
        $this->actingAs($project->principalStudent)->get(route('student.projects.show', $project))
            ->assertOk()->assertSee('Kết luận riêng tư');
    }

    public function test_unreceived_project_and_duplicate_first_record_are_rejected(): void
    {
        $this->actingAs($this->user(UserRole::SchoolStaff));
        $submitted = $this->project(ProjectStatus::Submitted);
        $this->post($this->storeUrl($submitted), $this->data())->assertSessionHasErrors('review_result');
        $this->assertDatabaseCount('project_review_results', 0);

        $received = $this->project();
        $this->post($this->storeUrl($received), $this->data())->assertRedirect();
        $this->post($this->storeUrl($received), $this->data())->assertSessionHasErrors('review_result');
        $this->assertDatabaseCount('project_review_results', 1);
    }

    public function test_required_fields_date_outcome_and_client_assigned_fields_are_validated(): void
    {
        $this->actingAs($this->user(UserRole::SchoolStaff));
        $project = $this->project();

        foreach ([
            ['reviewed_on' => '2026-11-03'],
            ['outcome' => 'needs_revision'],
            ['conclusion' => ''],
            ['source_reference' => ''],
            ['recorded_by_user_id' => 999],
            ['version_number' => 9],
            ['project_id' => 999],
        ] as $invalid) {
            $this->post($this->storeUrl($project), array_replace($this->data(), $invalid))->assertSessionHasErrors();
        }
        $this->assertDatabaseCount('project_review_results', 0);
    }

    public function test_reviewed_document_must_belong_to_this_project(): void
    {
        $this->actingAs($this->user(UserRole::SchoolStaff));
        $project = $this->project();
        $other = $this->project();
        $foreignDocument = $this->document($other);

        $this->post($this->storeUrl($project), $this->data(['reviewed_document_id' => $foreignDocument->id]))
            ->assertSessionHasErrors('reviewed_document_id');
        $this->assertDatabaseCount('project_review_results', 0);

        $ownDocument = $this->document($project);
        $this->post($this->storeUrl($project), $this->data(['reviewed_document_id' => $ownDocument->id]))
            ->assertRedirect();
        $this->assertSame($ownDocument->id, ProjectReviewResult::sole()->reviewed_document_id);
    }

    public function test_staff_edits_the_unpublished_record_in_place_and_cannot_edit_after_publication(): void
    {
        $project = $this->project();
        $this->actingAs($this->user(UserRole::SchoolStaff))->post($this->storeUrl($project), $this->data())->assertRedirect();
        $result = ProjectReviewResult::sole();
        $update = $this->updateUrl($project, $result);
        $data = $this->data(['expected_version' => 1, 'conclusion' => 'Nội dung nhập đã được kiểm tra']);
        $this->get(route('school-staff.projects.show', $project))->assertOk()->assertSee($update)
            ->assertSee('Sau khi công bố, kết quả sẽ bị khóa');
        $this->patch($update, $data)->assertSessionHasNoErrors();
        $this->assertSame($result->id, ProjectReviewResult::sole()->id);
        $this->assertSame(1, $result->refresh()->version_number);
        $this->assertSame($data['conclusion'], $result->conclusion);
        $this->assertNull($result->correction_reason);
        $this->assertDatabaseCount('project_review_result_publications', 0);

        $this->post($this->publishUrl($project, $result), ['expected_version' => 1, 'confirm_publication' => 1])
            ->assertSessionHasNoErrors();
        $this->patch($update, array_replace($data, ['conclusion' => 'Không được sửa']))->assertSessionHasErrors('review_result');
        $this->post($this->storeUrl($project), $this->data())->assertSessionHasErrors('review_result');
        $this->post($this->storeUrl($project).'/corrections', $data)->assertNotFound();
        $this->delete($update)->assertStatus(405);
        $this->get(route('school-staff.projects.show', $project))->assertOk()->assertDontSee('action="'.$update.'"', false)
            ->assertDontSee('Chỉnh sửa kết quả chưa công bố');
        $this->assertSame($data['conclusion'], ProjectReviewResult::sole()->conclusion);
    }

    public function test_update_rejects_foreign_results_and_client_supplied_correction_data(): void
    {
        $project = $this->project();
        $this->actingAs($this->user(UserRole::SchoolStaff))->post($this->storeUrl($project), $this->data())->assertRedirect();
        $result = ProjectReviewResult::sole();
        $this->patch($this->updateUrl($this->project(), $result), $this->data(['expected_version' => 1]))->assertNotFound();
        $this->patch($this->updateUrl($project, $result), $this->data(['expected_version' => 0]))
            ->assertSessionHasErrors('expected_version');
        $this->patch($this->updateUrl($project, $result), $this->data([
            'expected_version' => 1, 'correction_reason' => 'Không tiếp nhận dữ liệu này',
        ]))->assertSessionHasErrors('correction_reason');
    }

    public function test_publish_exposes_only_the_published_version_and_notifies_only_the_principal(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $otherStudent = $this->user(UserRole::Student);
        $project = $this->project();
        $this->actingAs($staff)->post($this->storeUrl($project), $this->data([
            'recommendation_note' => 'Gửi sinh viên',
        ]))->assertRedirect();
        $result = ProjectReviewResult::sole();

        $this->post($this->publishUrl($project, $result), ['expected_version' => 1, 'confirm_publication' => 1])->assertRedirect();
        $publication = ProjectReviewResultPublication::sole();
        $this->assertSame($result->id, $publication->project_review_result_id);
        $this->assertSame($staff->id, $publication->published_by_user_id);
        $this->assertSame(1, $project->principalStudent->notifications()->count());
        $this->assertSame(0, $otherStudent->notifications()->count());
        $notification = $project->principalStudent->notifications()->firstOrFail();
        $this->assertSame(InAppNotificationType::ReviewResultPublished->value, $notification->type);
        $this->assertSame($publication->id, $notification->data['source_event_id']);
        $this->assertSame('student_project', $notification->data['action']);
        $this->assertStringNotContainsString('Căn cứ nội bộ', json_encode($notification->data));

        $this->actingAs($project->principalStudent)->get(route('student.projects.show', $project))
            ->assertOk()->assertSee('Kết luận riêng tư')->assertSee('Gửi sinh viên')
            ->assertDontSee('Căn cứ nội bộ')->assertDontSee('Thông tin nội bộ')
            ->assertSee('chưa phải quyết định phê duyệt');
        $this->post(route('notifications.open', $notification->id))->assertRedirect(route('student.projects.show', $project));
        $this->actingAs($otherStudent)->get(route('student.projects.show', $project))->assertNotFound();
    }

    public function test_publish_requires_confirmation_and_rejects_duplicate_and_foreign_results(): void
    {
        $this->actingAs($this->user(UserRole::SchoolStaff));
        $project = $this->project();
        $this->post($this->storeUrl($project), $this->data())->assertRedirect();
        $result = ProjectReviewResult::sole();

        $this->post($this->publishUrl($project, $result), ['expected_version' => 1])->assertSessionHasErrors('confirm_publication');
        $confirmed = ['expected_version' => 1, 'confirm_publication' => 1];
        $this->post($this->publishUrl($this->project(), $result), $confirmed)->assertNotFound();
        $this->post($this->publishUrl($project, $result), ['expected_version' => 2] + $confirmed)->assertSessionHasErrors('review_result');
        $this->post($this->publishUrl($project, $result), $confirmed)->assertSessionHasNoErrors();
        $this->post($this->publishUrl($project, $result), $confirmed)->assertSessionHasErrors('review_result');
        $this->assertDatabaseCount('project_review_result_publications', 1);
        $this->assertSame(1, $project->principalStudent->notifications()->count());
    }

    public function test_legacy_unpublished_correction_is_read_only_and_does_not_replace_the_published_result(): void
    {
        $this->actingAs($this->user(UserRole::SchoolStaff));
        $project = $this->project();
        $this->post($this->storeUrl($project), $this->data())->assertRedirect();
        $first = ProjectReviewResult::sole();
        $this->post($this->publishUrl($project, $first), ['expected_version' => 1, 'confirm_publication' => 1])
            ->assertSessionHasNoErrors();
        $legacy = $project->reviewResults()->create(array_replace($first->replicate()->getAttributes(), [
            'version_number' => 2, 'conclusion' => 'Kết luận lưu theo quy tắc cũ', 'correction_reason' => 'Lịch sử nội bộ',
        ]));

        $this->get(route('school-staff.projects.show', $project))->assertOk()->assertSee('Lịch sử nội bộ')
            ->assertDontSee($this->updateUrl($project, $legacy));
        $this->post($this->publishUrl($project, $legacy), ['expected_version' => 2, 'confirm_publication' => 1])
            ->assertSessionHasErrors('review_result');
        $this->actingAs($project->principalStudent)->get(route('student.projects.show', $project))
            ->assertOk()->assertSee('Kết luận riêng tư')->assertDontSee('Kết luận lưu theo quy tắc cũ');
        $this->assertDatabaseCount('project_review_results', 2);
        $this->assertDatabaseCount('project_review_result_publications', 1);
        $this->assertSame(1, $project->principalStudent->notifications()->count());
    }

    public function test_student_lecturer_admin_and_unverified_staff_cannot_modify_results(): void
    {
        $project = $this->project();
        foreach ([UserRole::Student, UserRole::Lecturer, UserRole::Admin] as $role) {
            $this->actingAs($this->user($role))
                ->post($this->storeUrl($project), $this->data())->assertForbidden();
        }
        $unverified = User::factory()->unverified()->create(['role' => UserRole::SchoolStaff]);
        $this->actingAs($unverified)->post($this->storeUrl($project), $this->data())
            ->assertRedirect(route('verification.notice'));
        $this->assertDatabaseCount('project_review_results', 0);
    }

    public function test_non_staff_cannot_update_or_publish_even_when_a_result_exists(): void
    {
        $project = $this->project();
        $this->actingAs($this->user(UserRole::SchoolStaff))
            ->post($this->storeUrl($project), $this->data())->assertRedirect();
        $result = ProjectReviewResult::sole();

        foreach ([UserRole::Student, UserRole::Lecturer, UserRole::Admin] as $role) {
            $this->actingAs($this->user($role))
                ->patch($this->updateUrl($project, $result), $this->data(['expected_version' => 1]))->assertForbidden();
            $this->post($this->publishUrl($project, $result), ['expected_version' => 1, 'confirm_publication' => 1])->assertForbidden();
        }

        $this->assertDatabaseCount('project_review_results', 1);
        $this->assertDatabaseCount('project_review_result_publications', 0);
    }

    public function test_published_user_supplied_text_is_escaped_in_student_view(): void
    {
        $project = $this->project();
        $this->actingAs($this->user(UserRole::SchoolStaff))
            ->post($this->storeUrl($project), $this->data([
                'conclusion' => "Dòng đầu\n<script>alert('x')</script>",
                'recommendation_note' => '<b>Gợi ý</b>',
            ]))->assertRedirect();
        $this->post($this->publishUrl($project, ProjectReviewResult::sole()), ['expected_version' => 1, 'confirm_publication' => 1])
            ->assertRedirect();

        $this->actingAs($project->principalStudent)
            ->get(route('student.projects.show', $project))
            ->assertOk()
            ->assertSee(e("Dòng đầu\n<script>alert('x')</script>"), false)
            ->assertSee(e('<b>Gợi ý</b>'), false)
            ->assertDontSee('<script>', false)
            ->assertDontSee('<b>Gợi ý</b>', false);
    }

    public function test_notification_failure_rolls_back_publication_without_deleting_internal_result(): void
    {
        $this->actingAs($this->user(UserRole::SchoolStaff));
        $project = $this->project();
        $this->post($this->storeUrl($project), $this->data())->assertRedirect();
        $result = ProjectReviewResult::sole();
        DatabaseNotification::creating(fn () => throw new RuntimeException('Simulated notification failure'));

        try {
            $this->withoutExceptionHandling()->post($this->publishUrl($project, $result), ['expected_version' => 1, 'confirm_publication' => 1]);
            $this->fail('Expected notification failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated notification failure', $exception->getMessage());
        } finally {
            DatabaseNotification::flushEventListeners();
        }

        $this->assertDatabaseCount('project_review_results', 1);
        $this->assertDatabaseCount('project_review_result_publications', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    private function user(UserRole $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'approved_at' => $role === UserRole::Lecturer ? now() : null,
        ]);
    }

    private function project(ProjectStatus $status = ProjectStatus::Received): Project
    {
        $project = Project::create([
            'principal_student_id' => $this->user(UserRole::Student)->id,
            'supervisor_lecturer_id' => $this->user(UserRole::Lecturer)->id,
            'title' => 'Đề tài kết quả hội đồng',
            'status' => $status,
            'submitted_at' => now(),
        ]);
        if ($status === ProjectStatus::Received) {
            $project->reviewScheduleEvents()->create([
                'version_number' => 1,
                'event_type' => ReviewScheduleEventType::Scheduled,
                'scheduled_at' => '2026-11-02 07:00:00',
                'location' => 'Phòng thẩm định',
                'recorded_by_user_id' => $this->user(UserRole::SchoolStaff)->id,
                'created_at' => now(),
            ]);
        }

        return $project;
    }

    private function document(Project $project): ProjectDocument
    {
        return $project->documents()->create([
            'uploaded_by_user_id' => $project->principal_student_id,
            'original_name' => 'thuyet-minh.pdf',
            'stored_path' => 'projects/'.$project->id.'/test.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 100,
            'version_number' => 1,
        ]);
    }

    private function data(array $overrides = []): array
    {
        return array_replace([
            'expected_version' => 0,
            'reviewed_on' => '2026-11-02',
            'outcome' => ReviewOutcome::Passed->value,
            'conclusion' => 'Kết luận riêng tư',
            'recommendation_note' => null,
            'source_reference' => 'Căn cứ nội bộ',
            'reviewed_document_id' => null,
            'meeting_completed_confirmation' => '1',
        ], $overrides);
    }

    private function storeUrl(Project $project): string
    {
        return route('school-staff.projects.review-results.store', $project);
    }

    private function updateUrl(Project $project, ProjectReviewResult $result): string
    {
        return route('school-staff.projects.review-results.update', [$project, $result]);
    }

    private function publishUrl(Project $project, ProjectReviewResult $result): string
    {
        return route('school-staff.projects.review-results.publish', [$project, $result]);
    }
}
