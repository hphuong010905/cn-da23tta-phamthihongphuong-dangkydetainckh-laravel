<?php

namespace Tests\Feature\Projects;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectAcceptanceRequest;
use App\Models\ProjectAcceptanceResult;
use App\Models\ProjectDecision;
use App\Models\ProjectLifecycleEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;
    private User $student;
    private User $lecturer;
    private User $staff;
    private int $contractId;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo(now()->setDate(2026, 12, 16)->setTime(10, 0));
        $this->student = User::factory()->create(['role' => UserRole::Student]);
        $this->lecturer = User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => now()]);
        $this->staff = User::factory()->create(['role' => UserRole::SchoolStaff]);
        $this->project = Project::create([
            'title' => 'Hồ sơ nghiệm thu thử', 'principal_student_id' => $this->student->id,
            'supervisor_lecturer_id' => $this->lecturer->id, 'status' => ProjectStatus::Received, 'submitted_at' => now(),
        ]);
        $this->project->forceFill(['lifecycle_stage' => 'in_progress', 'execution_started_on' => '2026-10-01',
            'original_due_on' => '2026-12-30', 'current_due_on' => '2026-12-30'])->save();
        $proposal = $this->project->documents()->create([
            'original_name' => 'proposal.pdf', 'stored_path' => 'test/proposal.pdf', 'mime_type' => 'application/pdf',
            'size_bytes' => 150, 'version_number' => 1, 'uploaded_by_user_id' => $this->student->id,
        ]);
        $decision = ProjectDecision::create([
            'decision_number' => 'QD-ASSIGNMENT', 'decision_type' => 'assignment', 'subject' => 'Giao nhiệm vụ',
            'issuing_authority' => 'Trường', 'issued_on' => today(), 'original_name' => 'qd.pdf', 'stored_path' => 'test/qd.pdf',
            'mime_type' => 'application/pdf', 'size_bytes' => 18, 'recorded_by_user_id' => $this->staff->id, 'recorded_at' => now(),
        ]);
        $link = $decision->links()->create(['project_id' => $this->project->id, 'approved_document_id' => $proposal->id]);
        $this->contractId = $this->project->contracts()->create([
            'assignment_link_id' => $link->id, 'contract_number' => 'HD-08', 'contract_title' => 'Hợp đồng',
            'signed_on' => today(), 'original_name' => 'hd.pdf', 'stored_path' => 'test/hd.pdf', 'mime_type' => 'application/pdf',
            'size_bytes' => 150, 'recorded_by_user_id' => $this->staff->id, 'recorded_at' => now(),
        ])->id;
        $this->project->lifecycleEvents()->create([
            'event_type' => 'execution_started', 'to_stage' => 'in_progress', 'contract_id' => $this->contractId,
            'assignment_link_id' => $link->id, 'changed_by_user_id' => $this->staff->id, 'occurred_at' => now(),
        ]);
    }

    public function test_application_numbering_returns_scope_and_current_authority(): void
    {
        $this->actingAs($this->student)->get($this->url('show'))->assertOk()->assertSee('Nộp hồ sơ nghiệm thu');
        $this->post($this->url('submit'), $this->applicationData(0, ['current_due_on' => '2026-12-29']))->assertSessionHasErrors('acceptance');
        $this->post($this->url('submit'), $this->applicationData(0, ['contract_id' => $this->contractId + 1]))->assertSessionHasErrors('acceptance');
        $previous = 0;
        foreach (range(1, 4) as $version) {
            $application = $this->submit($previous);
            $this->assertSame($version, $application->attempt_number);
            $this->post($this->url('submit'), $this->applicationData($application->id))->assertSessionHasErrors('acceptance');
            $this->actingAs($this->staff)->post($this->url('inspect', $application), ['outcome' => 'confirmed'])
                ->assertSessionHasErrors('acceptance');
            $this->actingAs($this->lecturer)->post($this->url('review', $application), ['outcome' => 'returned'])
                ->assertSessionHasErrors('feedback');
            if ($version % 2) {
                $this->post($this->url('review', $application), ['outcome' => 'returned', 'feedback' => 'Thiếu sản phẩm'])
                    ->assertSessionHasNoErrors();
            } else {
                $this->post($this->url('review', $application), ['outcome' => 'confirmed'])->assertSessionHasNoErrors();
                $this->actingAs($this->staff)->post($this->url('inspect', $application), ['outcome' => 'returned', 'feedback' => 'Chưa đủ hồ sơ'])
                    ->assertSessionHasNoErrors();
            }
            $previous = $application->id;
        }
        $this->assertDatabaseCount('project_acceptance_documents', 8);
        $this->assertCount(8, Storage::disk('local')->allFiles('acceptance'));
        $this->assertDatabaseCount('project_acceptance_results', 0);
    }

    public function test_council_schedule_and_editing_an_unpublished_result_require_distinct_steps(): void
    {
        $application = $this->received();
        $this->post($this->url('schedule', $application), $this->scheduleData())->assertSessionHasErrors('acceptance');
        $this->post($this->url('council', $application), $this->authorityData())->assertSessionHasNoErrors();
        $this->post($this->url('council', $application), $this->authorityData())->assertSessionHasErrors('acceptance');
        $this->post($this->url('schedule', $application), $this->scheduleData())->assertSessionHasNoErrors();
        $first = $application->schedules()->sole();
        $this->post($this->url('record-result', $application), $this->resultData($first->id))->assertSessionHasErrors('acceptance');
        $this->post($this->url('schedule', $application), $this->scheduleData('rescheduled', 1))->assertSessionHasErrors('reason');
        $this->post($this->url('schedule', $application), $this->scheduleData('rescheduled', 1, ['reason' => 'Đổi hội trường']))
            ->assertSessionHasNoErrors();
        $this->post($this->url('schedule', $application), $this->scheduleData('cancelled', 2, ['reason' => 'Hủy lịch cũ']))
            ->assertSessionHasNoErrors();
        $this->post($this->url('schedule', $application), $this->scheduleData('scheduled', 3))->assertSessionHasNoErrors();
        $this->travel(2)->minutes();
        $result = $this->record($application);
        $this->get($this->url('show'))->assertOk()->assertSee('Chỉnh sửa kết quả chưa công bố')
            ->assertSee('Sau khi công bố, kết quả sẽ bị khóa');
        $input = $this->resultData($result->acceptance_schedule_event_id, ['expected_version' => 1, 'evidence' => null,
            'average_score' => '8.50', 'classification' => 'Tốt']);
        $this->patch($this->url('update-result', $application, $result), $input)->assertSessionHasNoErrors();
        $this->assertSame($result->id, $application->results()->sole()->id);
        $this->assertSame('Tốt', $result->refresh()->classification);
        $this->assertNull($result->publication);
        $this->post($this->url('publish', $application, $result))->assertSessionHasErrors('confirm_publication');
        $this->publish($application, $result);
        $this->assertSame('awaiting_finalization', $this->project->fresh()->lifecycle_stage);
        $this->assertNull($this->project->fresh()->closed_at);
        $this->assertNull($result->fresh()->finalization_due_at);
        $this->assertDatabaseCount('project_acceptance_schedule_events', 4);
        $this->assertDatabaseCount('project_acceptance_result_attachments', 1);
    }

    public function test_finalization_returns_and_only_confirmation_completes_project(): void
    {
        $application = $this->scheduled();
        $result = $this->record($application);
        $this->publish($application, $result);
        $first = $this->submitFinal($result);
        $this->post($this->url('submit-final'), $this->finalData($result, $first->id))->assertSessionHasErrors('acceptance');
        $this->actingAs($this->staff)->post($this->url('review-final', $first), ['outcome' => 'returned'])->assertSessionHasErrors('feedback');
        $this->post($this->url('review-final', $first), ['outcome' => 'returned', 'feedback' => 'Bổ sung minh chứng'])->assertSessionHasNoErrors();
        $this->assertNull($this->project->fresh()->closed_at);
        $second = $this->submitFinal($result, $first->id);
        $this->actingAs($this->staff)->post($this->url('review-final', $second), ['outcome' => 'confirmed'])->assertSessionHasNoErrors();
        $this->post($this->url('review-final', $second), ['outcome' => 'confirmed'])->assertSessionHasErrors('acceptance');
        $this->assertSame('completed', $this->project->fresh()->lifecycle_stage);
        $this->assertNotNull($this->project->fresh()->closed_at);
        $this->assertFalse(Project::unfinished()->whereKey($this->project)->exists());
        $this->assertDatabaseHas('project_lifecycle_events', ['related_event_id' => $second->id, 'to_stage' => 'completed']);
        $this->assertDatabaseCount('project_acceptance_documents', 6);
    }

    public function test_published_result_is_locked_and_legacy_draft_does_not_block_finalization(): void
    {
        $application = $this->scheduled();
        $result = $this->record($application, ['finalization_due_at' => now()->addHour()->format('Y-m-d\TH:i')]);
        $initialFiles = Storage::disk('local')->allFiles('acceptance');
        $updateUrl = $this->url('update-result', $application, $result);
        $input = $this->resultData($result->acceptance_schedule_event_id, ['expected_version' => 1, 'conclusion' => 'Thao tác bị chặn']);
        $this->actingAs($this->student)->patch($updateUrl, $input)->assertForbidden();
        $this->actingAs($this->staff)->patch($updateUrl.'/99', $input)->assertNotFound();
        $this->publish($application, $result);

        $this->patch($updateUrl, $input)->assertSessionHasErrors('acceptance');
        $this->post($this->url('record-result', $application), $input)->assertSessionHasErrors('acceptance');
        $this->post($this->url('publish', $application, $result), ['confirm_publication' => 1])->assertSessionHasErrors('acceptance');
        $this->delete($updateUrl)->assertStatus(405);
        $this->get($this->url('show'))->assertOk()->assertDontSee('Chỉnh sửa kết quả chưa công bố')->assertDontSee('action="'.$updateUrl.'"', false);
        $this->assertSame('Nội dung kết luận', $application->results()->sole()->conclusion);
        $this->assertSame($initialFiles, Storage::disk('local')->allFiles('acceptance'));

        $legacy = $application->results()->create(array_replace($result->replicate()->getAttributes(), [
            'version_number' => 2, 'correction_reason' => 'Lý do theo quy tắc cũ', 'conclusion' => 'Kết quả nội bộ cũ',
        ]));
        $this->post($this->url('publish', $application, $legacy), ['confirm_publication' => 1])->assertSessionHasErrors('acceptance');
        $this->get($this->url('show'))->assertOk()->assertSee('Bản lưu cũ · Chỉ xem');
        $this->actingAs($this->student)->get($this->url('show'))->assertOk()->assertDontSee('Kết quả nội bộ cũ');
        $submission = $this->submitFinal($result);
        $this->assertSame($result->id, $submission->acceptance_result_id);
        $this->actingAs($this->staff)->post($this->url('review-final', $submission), [
            'outcome' => 'returned', 'feedback' => 'Bổ sung tập tin',
        ])->assertSessionHasNoErrors();
        $this->travel(2)->hours();
        $this->actingAs($this->student)->post($this->url('submit-final'), $this->finalData($result, $submission->id))
            ->assertSessionHasErrors('acceptance');
        $this->assertDatabaseCount('project_acceptance_result_publications', 1);
        $this->assertNull($this->project->fresh()->closed_at);
    }

    public function test_failed_result_requires_authorization_and_correct_retry_history(): void
    {
        $application = $this->scheduled();
        $result = $this->record($application, ['result' => 'failed']);
        $this->publish($application, $result);
        $this->assertSame('acceptance_failed', $this->project->fresh()->lifecycle_stage);
        $this->assertNull($this->project->fresh()->closed_at);
        $this->actingAs($this->student)->post($this->url('submit'), $this->applicationData($application->id))->assertSessionHasErrors('acceptance');
        $this->actingAs($this->staff)->post($this->url('authority'), $this->authorityData(['purpose' => 'acceptance_reexamination']))
            ->assertSessionHasNoErrors();
        $authorization = $this->project->lifecycleEvents()->where('event_type', 'acceptance_reexam_authorized')->sole();
        $retry = $this->submit($application->id);
        $this->assertSame($result->id, $retry->previous_acceptance_result_id);
        $this->assertSame($authorization->decision_link_id, $retry->authorization_decision_link_id);
        $this->actingAs($this->lecturer)->post($this->url('review', $retry), ['outcome' => 'confirmed'])->assertSessionHasNoErrors();
        $this->actingAs($this->staff)->post($this->url('inspect', $retry), ['outcome' => 'confirmed'])->assertSessionHasNoErrors();
        $this->post($this->url('council', $retry), $this->authorityData(['decision_number' => 'QD-NT-LAI']))->assertSessionHasNoErrors();
        $this->post($this->url('schedule', $retry), $this->scheduleData())->assertSessionHasNoErrors();
        $this->travel(2)->minutes();
        $newResult = $this->record($retry);
        $this->publish($retry, $newResult);
        $this->assertNotSame($result->id, $newResult->id);
        $this->assertEquals(1, $newResult->version_number);
        $this->assertDatabaseCount('project_acceptance_result_publications', 2);
        $this->actingAs($this->staff)->post($this->url('close'), ['closure' => 'closed_unsuccessful',
            'authority_reference' => 'VB-03', 'reason' => 'Kết quả đợt mới đã đạt', 'confirm_closure' => 1])->assertSessionHasErrors('acceptance');
    }

    public function test_closure_modes_and_private_history_access(): void
    {
        $application = $this->scheduled();
        $result = $this->record($application, ['result' => 'failed']);
        $this->publish($application, $result);
        $this->actingAs($this->student)->post($this->url('close'), ['closure' => 'closed_unsuccessful'])->assertForbidden();
        $this->actingAs($this->staff)->post($this->url('close'), [
            'closure' => 'closed_unsuccessful', 'reason' => 'Theo kết quả', 'confirm_closure' => 1,
        ])->assertSessionHasErrors('authority_reference');
        $this->post($this->url('authority'), $this->authorityData(['purpose' => 'closed_unsuccessful']))
            ->assertSessionHasNoErrors();
        $authority = $this->project->assignmentLinks()->whereHas('decision', fn ($q) => $q->where('decision_type', 'closed_unsuccessful'))->sole();
        $this->post($this->url('close'), ['closure' => 'closed_unsuccessful', 'reason' => 'Theo văn bản đã lưu',
            'decision_link_id' => $authority->id, 'confirm_closure' => 1])->assertSessionHasNoErrors();
        $this->assertSame('closed_unsuccessful', $this->project->fresh()->lifecycle_stage);
        $this->assertNotNull($this->project->fresh()->closed_at);
        $this->get($this->url('download-evidence', $application, $result, $result->attachments()->sole()))->assertDownload('official.pdf');
        $this->post($this->url('close'), ['closure' => 'project_stopped', 'reason' => 'Đóng lần nữa',
            'authority_reference' => 'VB', 'confirm_closure' => 1])->assertSessionHasErrors('acceptance');
    }

    public function test_member_sees_only_published_results_and_cannot_download_files(): void
    {
        $application = $this->scheduled();
        $result = $this->record($application);
        $member = User::factory()->create(['role' => UserRole::Student]);
        $this->project->members()->create(['user_id' => $member->id, 'name' => $member->name, 'email' => $member->email]);
        $this->actingAs($member)->get($this->url('show'))->assertOk()->assertDontSee('Nội dung kết luận');
        $this->get($this->url('download-document', $application, $application->documents()->first()))->assertForbidden();
        $this->actingAs($this->student)->get($this->url('download-evidence', $application, $result, $result->attachments()->sole()))->assertForbidden();
        $this->publish($application, $result);
        $this->actingAs($member)->get($this->url('show'))->assertOk()->assertSee('Nội dung kết luận')->assertDontSee('official.pdf');
        $this->post($this->url('submit-final'), $this->finalData($result))->assertForbidden();
    }

    public function test_authority_reference_can_close_by_cancellation_or_stop_without_result(): void
    {
        foreach (['project_cancelled', 'project_stopped'] as $outcome) {
            $project = $this->project->replicate();
            $project->save();
            $this->actingAs($this->staff)->post(route('acceptance.close', $project), ['closure' => $outcome,
                'reason' => 'Lý do có thẩm quyền', 'authority_reference' => 'QD-ĐÓNG', 'confirm_closure' => 1])->assertSessionHasNoErrors();
            $this->assertSame($outcome, $project->fresh()->lifecycle_stage);
            $this->assertNotNull($project->fresh()->closed_at);
            $this->assertStringContainsString('QD-ĐÓNG', $project->lifecycleEvents()->sole()->reason);
        }
    }

    private function url(string $action, mixed ...$args): string
    {
        return route('acceptance.'.$action, [$this->project, ...$args]);
    }

    private function pdf(string $name): UploadedFile
    {
        return UploadedFile::fake()->create($name, 1, 'application/pdf');
    }

    private function files(): array
    {
        return ['report' => $this->pdf('report.pdf'), 'product' => $this->pdf('product.pdf')];
    }

    private function applicationData(int $previous = 0, array $patch = []): array
    {
        return $patch + ['previous_request_id' => $previous, 'contract_id' => $this->contractId, 'current_due_on' => '2026-12-30',
            'completion_summary' => 'Kết quả nghiên cứu', 'products_summary' => 'Sản phẩm theo thuyết minh', 'files' => $this->files()];
    }

    private function submit(int $previous = 0): ProjectAcceptanceRequest
    {
        $this->actingAs($this->student)->post($this->url('submit'), $this->applicationData($previous))->assertSessionHasNoErrors();

        return $this->project->acceptanceRequests()->latest('id')->firstOrFail();
    }

    private function received(): ProjectAcceptanceRequest
    {
        $application = $this->submit();
        $this->actingAs($this->lecturer)->post($this->url('review', $application), ['outcome' => 'confirmed'])->assertSessionHasNoErrors();
        $this->actingAs($this->staff)->post($this->url('inspect', $application), ['outcome' => 'confirmed'])->assertSessionHasNoErrors();

        return $application;
    }

    private function authorityData(array $patch = []): array
    {
        return $patch + ['decision_number' => 'QD-08', 'issuing_authority' => 'Trường', 'subject' => 'Văn bản trường',
            'issued_on' => today()->format('Y-m-d'), 'file' => $this->pdf('decision.pdf')];
    }

    private function scheduleData(string $operation = 'scheduled', int $version = 0, array $patch = []): array
    {
        return $patch + ['operation' => $operation, 'expected_version' => $version,
            'scheduled_at' => now()->addMinute()->format('Y-m-d\TH:i'), 'location' => 'Hội trường'];
    }

    private function scheduled(): ProjectAcceptanceRequest
    {
        $application = $this->received();
        $this->post($this->url('council', $application), $this->authorityData())->assertSessionHasNoErrors();
        $this->post($this->url('schedule', $application), $this->scheduleData())->assertSessionHasNoErrors();
        $this->travel(2)->minutes();

        return $application;
    }

    private function resultData(int $schedule, array $patch = []): array
    {
        return $patch + ['expected_version' => 0, 'schedule_id' => $schedule, 'evaluated_on' => today()->format('Y-m-d'),
            'result' => 'passed', 'conclusion' => 'Nội dung kết luận', 'source_reference' => 'BM-NT-1', 'evidence' => $this->pdf('official.pdf')];
    }

    private function record(ProjectAcceptanceRequest $application, array $patch = []): ProjectAcceptanceResult
    {
        $this->actingAs($this->staff)->post($this->url('record-result', $application),
            $this->resultData($application->schedules()->latest('version_number')->firstOrFail()->id, $patch))->assertSessionHasNoErrors();

        return $application->results()->latest('version_number')->firstOrFail();
    }

    private function publish(ProjectAcceptanceRequest $application, ProjectAcceptanceResult $result): void
    {
        $this->actingAs($this->staff)->post($this->url('publish', $application, $result), ['confirm_publication' => 1])->assertSessionHasNoErrors();
    }

    private function finalData(ProjectAcceptanceResult $result, int $previous = 0): array
    {
        return ['result_id' => $result->id, 'previous_submission_id' => $previous, 'files' => $this->files()];
    }

    private function submitFinal(ProjectAcceptanceResult $result, int $previous = 0): ProjectLifecycleEvent
    {
        $this->actingAs($this->student)->post($this->url('submit-final'), $this->finalData($result, $previous))->assertSessionHasNoErrors();

        return $this->project->lifecycleEvents()->where('event_type', 'acceptance_finalization_submitted')->latest('id')->firstOrFail();
    }
}
