<?php

namespace Tests\Feature\Projects;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectContract;
use App\Models\ProjectDecision;
use App\Models\ProjectExtensionDecision;
use App\Models\ProjectExtensionRequest;
use App\Models\ProjectLifecycleEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectExtensionsTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;
    private User $student;
    private User $staff;
    private User $supervisor;
    private ProjectContract $contract;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo(now()->setDate(2026, 12, 16)->setTime(10, 0));
        $this->student = User::factory()->create(['role' => UserRole::Student]);
        $this->staff = User::factory()->create(['role' => UserRole::SchoolStaff]);
        $this->supervisor = User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => now()]);
        $this->project = Project::create([
            'title' => 'Đề tài kiểm thử gia hạn', 'principal_student_id' => $this->student->id, 'supervisor_lecturer_id' => $this->supervisor->id,
            'status' => ProjectStatus::Received, 'submitted_at' => now(),
        ]);
        $this->project->forceFill(['lifecycle_stage' => 'in_progress', 'execution_started_on' => '2026-12-01',
            'current_due_on' => '2027-01-15', 'original_due_on' => '2027-01-15'])->save();
        $document = $this->project->documents()->create([
            'original_name' => 'approved.pdf', 'stored_path' => 'synthetic/approved.pdf', 'mime_type' => 'application/pdf',
            'size_bytes' => 18, 'version_number' => 1, 'uploaded_by_user_id' => $this->student->id,
        ]);
        $decision = ProjectDecision::create([
            'decision_number' => 'QD-07', 'decision_type' => 'assignment', 'subject' => 'Giao nhiệm vụ',
            'issuing_authority' => 'Trường', 'issued_on' => today(), 'original_name' => 'qd.pdf', 'stored_path' => 'synthetic/qd.pdf',
            'mime_type' => 'application/pdf', 'size_bytes' => 18, 'recorded_by_user_id' => $this->staff->id, 'recorded_at' => now(),
        ]);
        $link = $decision->links()->create(['project_id' => $this->project->id, 'approved_document_id' => $document->id]);
        $this->contract = $this->project->contracts()->create([
            'assignment_link_id' => $link->id, 'contract_number' => 'HD-07', 'contract_title' => 'Hợp đồng',
            'signed_on' => today(), 'original_name' => 'hd.pdf', 'stored_path' => 'synthetic/hd.pdf',
            'mime_type' => 'application/pdf', 'size_bytes' => 18, 'recorded_by_user_id' => $this->staff->id, 'recorded_at' => now(),
        ]);
        $this->project->lifecycleEvents()->create([
            'event_type' => ProjectLifecycleEvent::EXECUTION_STARTED, 'to_stage' => 'in_progress',
            'changed_by_user_id' => $this->staff->id, 'occurred_at' => now(), 'assignment_link_id' => $link->id,
            'contract_id' => $this->contract->id,
        ]);
    }

    public function test_owner_with_current_contract_only_can_submit_one_pending_application(): void
    {
        $this->actingAs($this->student)->get($this->url('show'))->assertOk()->assertSee('Nộp đơn đề nghị gia hạn');
        $this->post($this->url('submit'), $this->form(['requested_due_on' => '2027-01-15']))
            ->assertSessionHasErrors('requested_due_on');
        $this->post($this->url('submit'), $this->form(['contract_id' => $this->contract->id + 999]))
            ->assertSessionHasErrors('extension');
        $this->post($this->url('submit'), $this->form(['previous_due_on' => '2027-01-14']))
            ->assertSessionHasErrors('extension');
        $this->project->forceFill(['lifecycle_stage' => null])->save();
        $this->post($this->url('submit'), $this->form())->assertSessionHasErrors('extension');
        $this->project->forceFill(['lifecycle_stage' => 'in_progress'])->save();
        $item = $this->submit();
        $this->post($this->url('submit'), $this->form(['previous_request_id' => $item->id]))->assertSessionHasErrors('extension');
        $this->assertDatabaseCount('project_extension_requests', 1);
        $this->assertCount(1, Storage::disk('local')->allFiles('extensions'));
        $this->assertSame('2027-01-15', $this->project->fresh()->current_due_on->toDateString());
    }

    public function test_scope_applies_to_review_and_download_and_comments_are_required(): void
    {
        $item = $this->submit();
        $this->actingAs($this->staff)->post($this->url('record', $item), $this->decisionForm())->assertSessionHasErrors('extension');
        $wrong = User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => now()]);
        $this->actingAs($wrong)->post($this->url('review', $item), ['outcome' => 'confirmed'])->assertForbidden();
        $this->get($this->url('download.application', $item))->assertForbidden();

        $other = Project::create([
            'title' => 'Hồ sơ khác', 'principal_student_id' => $this->student->id, 'supervisor_lecturer_id' => $this->supervisor->id,
            'status' => ProjectStatus::Received, 'submitted_at' => now(),
        ]);
        $member = User::factory()->create(['role' => UserRole::Student]);
        $this->project->members()->create(['user_id' => $member->id, 'name' => $member->name, 'email' => $member->email]);
        $this->actingAs($member)->get($this->url('show'))->assertForbidden();
        $this->post($this->url('submit'), $this->form())->assertForbidden();
        $this->actingAs($this->student)->get(route('extensions.download.application', [$other, $item]))->assertNotFound();
        $this->actingAs($this->supervisor)->post($this->url('review', $item), ['outcome' => 'commented'])
            ->assertSessionHasErrors('feedback');
        $this->post($this->url('review', $item), ['outcome' => 'commented', 'feedback' => 'Xem lại tiến độ'])
            ->assertSessionHasNoErrors();
        $this->post($this->url('review', $item), ['outcome' => 'confirmed'])->assertSessionHasErrors('extension');
        $this->assertSame($this->supervisor->id, $item->fresh()->supervisor_reviewed_by_user_id);
        $this->get($this->url('download.application', $item))->assertDownload('request.pdf');
        $this->assertDatabaseHas('notifications', ['type' => 'extension_reviewed', 'notifiable_id' => $this->staff->id]);
    }

    public function test_approval_changes_only_current_due_on_at_publication_and_keeps_audit(): void
    {
        $item = $this->reviewed();
        $draft = $this->record($item, ['file' => $this->pdf('decision.pdf')]);
        $this->assertNull($draft->published_at);
        $this->assertSame('2027-01-15', $this->project->fresh()->current_due_on->toDateString());
        $this->actingAs($this->student)->get($this->url('show'))->assertOk()->assertDontSee('QD-XN-07');
        $this->get($this->url('download.decision', $item, $draft))->assertNotFound();
        $this->actingAs($this->staff)->post($this->url('publish', $item, $draft))->assertSessionHasErrors('confirm_release');
        $this->publish($item, $draft);
        $this->post($this->url('publish', $item, $draft), ['confirm_release' => 1])->assertSessionHasErrors('extension');
        $project = $this->project->fresh();
        $this->assertSame('2027-02-15', $project->current_due_on->toDateString());
        $this->assertSame('2027-01-15', $project->original_due_on->toDateString());
        $event = $project->lifecycleEvents()->where('event_type', 'extension_approved')->sole();
        $this->assertSame($draft->id, $event->extension_decision_id);
        $this->assertSame($this->contract->id, $event->contract_id);
        $this->actingAs($this->student)->get($this->url('download.decision', $item, $draft))->assertDownload('decision.pdf');
        $this->actingAs($this->supervisor)->get($this->url('download.decision', $item, $draft))->assertDownload('decision.pdf');
        $this->assertDatabaseHas('notifications', ['type' => 'extension_published', 'notifiable_id' => $this->student->id]);
    }

    public function test_threshold_is_a_warning_and_rejection_preserves_deadline(): void
    {
        $item = $this->reviewed();
        $this->actingAs($this->staff)->post($this->url('record', $item), $this->decisionForm(['approved_due_on' => '2027-08-15']))
            ->assertSessionHasErrors('extension');
        $granted = $this->record($item, ['approved_due_on' => '2027-08-15', 'exception_reason' => 'Căn cứ ngoại lệ']);
        $this->publish($item, $granted);
        $this->assertSame('Căn cứ ngoại lệ', $granted->fresh()->exception_reason);

        $second = $this->reviewed(['previous_request_id' => $item->id, 'previous_due_on' => '2027-08-15', 'requested_due_on' => '2027-09-01']);
        $this->actingAs($this->staff)->post($this->url('record', $second), $this->decisionForm(['approved_due_on' => '2027-09-01']))
            ->assertSessionHasErrors('extension');
        $denial = $this->record($second, ['outcome' => 'rejected', 'approved_due_on' => null]);
        $this->publish($second, $denial);
        $this->assertSame('2027-08-15', $this->project->fresh()->current_due_on->toDateString());
        $this->assertDatabaseCount('project_extension_decisions', 2);
        $this->assertSame(1, $this->project->lifecycleEvents()->where('event_type', 'extension_approved')->count());
    }

    public function test_corrections_preserve_versions_check_later_requests_and_require_confirmation(): void
    {
        $item = $this->reviewed();
        $original = $this->record($item);
        $this->publish($item, $original);
        $this->post($this->url('record', $item), $this->decisionForm([
            'expected_version' => 1, 'outcome' => 'rejected', 'approved_due_on' => null, 'student_feedback' => 'Hủy kết quả',
        ]))->assertSessionHasErrors('extension');

        $revision = $this->record($item, [
            'expected_version' => 1, 'approved_due_on' => '2027-02-25', 'student_feedback' => 'Hiệu chỉnh theo văn bản QD-BS',
        ]);
        $this->post($this->url('publish', $item, $revision), ['confirm_release' => 1])->assertSessionHasErrors('extension');
        $this->post($this->url('publish', $item, $revision), ['confirm_release' => 1, 'confirm_deadline_change' => 1])
            ->assertSessionHasNoErrors();
        $this->assertSame('2027-02-15', $original->fresh()->approved_due_on->toDateString());
        $this->assertSame('2027-02-25', $this->project->fresh()->current_due_on->toDateString());
        $this->submit(['previous_request_id' => $item->id, 'previous_due_on' => '2027-02-25', 'requested_due_on' => '2027-03-10']);
        $this->actingAs($this->staff)->post($this->url('record', $item), $this->decisionForm([
            'expected_version' => 2, 'student_feedback' => 'Văn bản hiệu chỉnh sau đơn khác',
        ]))->assertSessionHasErrors('extension');
    }

    public function test_grant_opens_plan_and_supplemental_month_gap_without_changing_saved_period(): void
    {
        $this->actingAs($this->staff)->post(route('progress.periods.store', $this->project), ['month' => '2027-01', 'due_at' => '2027-01-15T15:00'])
            ->assertSessionHasNoErrors();
        $period = $this->project->progressPeriods()->sole();
        $this->post(route('progress.periods.publish', [$this->project, $period]))->assertSessionHasNoErrors();
        $snapshot = $period->fresh()->getAttributes();

        $item = $this->reviewed();
        $this->publish($item, $this->record($item));
        $this->actingAs($this->staff)->get(route('progress.show', $this->project))->assertOk()->assertSee('2027-01-16');
        $this->post(route('progress.periods.store', $this->project), ['month' => '2027-01-16', 'due_at' => '2027-01-31T15:00'])
            ->assertSessionHasNoErrors();
        $this->post(route('progress.periods.store', $this->project), ['month' => '2027-01-16', 'due_at' => '2027-01-31T15:00'])
            ->assertSessionHasErrors('progress');
        $this->assertSame($snapshot, $period->fresh()->getAttributes());
        $this->assertSame('2027-01-31', $this->project->progressPeriods()->latest('id')->first()->period_end_on->toDateString());
        $this->post($this->url('record', $item), $this->decisionForm([
            'expected_version' => 1, 'approved_due_on' => '2027-01-25', 'student_feedback' => 'Văn bản giảm thời hạn',
        ]))->assertSessionHasErrors('extension');
        $this->actingAs($this->student)->post(route('progress.plans.store', $this->project), [
            'previous_plan_id' => 0, 'milestones' => [[
                'title' => 'Mốc trong thời gian gia hạn', 'description' => 'Công việc bổ sung',
                'planned_start_on' => '2027-01-20', 'planned_due_on' => '2027-02-12',
            ]],
        ])->assertSessionHasNoErrors();
    }

    private function url(string $name, mixed ...$ids): string
    {
        return route('extensions.'.$name, [$this->project, ...$ids]);
    }

    private function pdf(string $name): UploadedFile
    {
        return UploadedFile::fake()->create($name, 1, 'application/pdf');
    }

    private function form(array $data = []): array
    {
        return $data + ['contract_id' => $this->contract->id, 'previous_request_id' => 0, 'previous_due_on' => '2027-01-15',
            'requested_due_on' => '2027-03-01', 'completed_work' => 'Đã thu dữ liệu', 'remaining_work' => 'Phân tích thêm',
            'reason' => 'Cần thời gian bổ sung', 'file' => $this->pdf('request.pdf')];
    }

    private function submit(array $data = []): ProjectExtensionRequest
    {
        $this->actingAs($this->student)->post($this->url('submit'), $this->form($data))->assertSessionHasNoErrors();

        return $this->project->extensionRequests()->latest('id')->firstOrFail();
    }

    private function reviewed(array $data = []): ProjectExtensionRequest
    {
        $item = $this->submit($data);
        $this->actingAs($this->supervisor)->post($this->url('review', $item), ['outcome' => 'confirmed'])->assertSessionHasNoErrors();

        return $item;
    }

    private function decisionForm(array $data = []): array
    {
        return $data + ['expected_version' => 0, 'outcome' => 'approved',
            'approved_due_on' => '2027-02-15', 'decided_on' => '2026-12-16', 'source_reference' => 'QD-XN-07 · Cấp có thẩm quyền'];
    }

    private function record(ProjectExtensionRequest $item, array $data = []): ProjectExtensionDecision
    {
        $this->actingAs($this->staff)->post($this->url('record', $item), $this->decisionForm($data))->assertSessionHasNoErrors();

        return $item->decisions()->latest('version_number')->firstOrFail();
    }

    private function publish(ProjectExtensionRequest $item, ProjectExtensionDecision $decision): void
    {
        $this->actingAs($this->staff)->post($this->url('publish', $item, $decision), ['confirm_release' => 1])->assertSessionHasNoErrors();
    }
}
