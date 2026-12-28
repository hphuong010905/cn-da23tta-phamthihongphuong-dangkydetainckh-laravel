<?php

namespace Tests\Feature\Projects;

use App\Enums\InAppNotificationType;
use App\Enums\PostReviewInspectionOutcome;
use App\Enums\ProjectStatus;
use App\Enums\ReviewOutcome;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectDocumentContent;
use App\Models\ProjectPostReviewRequest;
use App\Models\ProjectPostReviewSubmission;
use App\Models\ProjectReviewMinute;
use App\Models\ProjectReviewResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class Be04cCompletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_upgrade_keeps_legacy_submissions_and_numbers_them_across_request_revisions(): void
    {
        $migration = require database_path('migrations/2026_12_05_000001_complete_post_review_workflow.php');
        $migration->down();
        $this->assertFalse(Schema::hasColumn('project_post_review_submissions', 'attempt_number'));
        [$project, $old, $staff] = $this->fixture();
        $new = $project->postReviewRequests()->create([
            'basis_review_result_id' => $old->basis_review_result_id, 'baseline_document_id' => $old->baseline_document_id,
            'project_review_minute_id' => $old->project_review_minute_id, 'instructions' => 'Phiên bản thay thế',
            'round_number' => 1, 'revision_number' => 2, 'created_by_user_id' => $staff->id, 'supersedes_request_id' => $old->id,
        ]);
        $old->update(['superseded_at' => now(), 'superseded_by_user_id' => $staff->id]);
        foreach ([$old, $new] as $index => $request) {
            $document = $project->documents()->create([
                'uploaded_by_user_id' => $project->principal_student_id, 'original_name' => 'legacy.pdf',
                'stored_path' => 'test-only/'.Str::uuid().'.pdf', 'mime_type' => 'application/pdf',
                'size_bytes' => 150, 'version_number' => $index + 2,
            ]);
            $request->submissions()->create([
                'project_document_id' => $document->id, 'submitted_by_user_id' => $project->principal_student_id,
                'submitted_at' => now(),
            ]);
        }
        $migration->up();
        $this->assertSame([1, 2], ProjectPostReviewSubmission::query()->orderBy('id')->pluck('attempt_number')->all());
        $this->assertSame([$old->id, $new->id], ProjectPostReviewSubmission::query()->orderBy('id')->pluck('project_post_review_request_id')->all());
        $this->assertDatabaseCount('project_documents', 3);
    }

    public function test_principal_submits_a_private_snapshot_staff_queue_and_published_history_are_scoped(): void
    {
        [$project, $request, $staff] = $this->fixture();
        [$otherProject] = $this->fixture();
        $student = $project->principalStudent;
        $this->actingAs($student)->get(route('student.projects.show', $project))
            ->assertOk()->assertSee('Còn 3 lượt')->assertSee('Tải tệp thuyết minh làm căn cứ');
        $this->post($this->submitUrl($project, $request), $this->proposal())
            ->assertRedirect(route('student.projects.show', $project))->assertSessionHas('status');
        $submission = $request->submissions()->sole();
        $this->assertSame(1, $submission->attempt_number);
        $this->assertSame(2, $submission->document->version_number);
        $this->assertSame('Mục tiêu lượt 1', $submission->document->content->objectives);
        Storage::disk('local')->assertExists($submission->document->stored_path);
        $this->assertDatabaseHas('notifications', ['type' => InAppNotificationType::PostReviewProposalSubmitted->value, 'notifiable_id' => $staff->id]);

        $this->actingAs($staff)->get(route('school-staff.projects.index', ['awaiting_inspection' => 1]))
            ->assertOk()->assertSee($project->title)->assertDontSee($otherProject->title);
        $this->get(route('school-staff.projects.show', ['project' => $project, 'tab' => 'review']))
            ->assertOk()->assertSee('Mục tiêu lượt 1')->assertSee('Ghi kết quả kiểm tra lượt 1');
        $this->get(route('school-staff.projects.documents.download', [$project, $submission->document]))
            ->assertDownload('proposal-1.pdf');
        $this->post($this->inspectUrl($project, $request, $submission), $this->inspection('reject', '0'))
            ->assertRedirect();
        $this->assertSame(PostReviewInspectionOutcome::Returned, $submission->inspection->outcome);
        $this->assertDatabaseHas('notifications', ['type' => InAppNotificationType::PostReviewProposalInspected->value, 'notifiable_id' => $student->id]);
        $this->get(route('school-staff.projects.index', ['awaiting_inspection' => 1]))
            ->assertOk()->assertDontSee($project->title);
        $this->actingAs($student)->get(route('student.projects.show', $project))
            ->assertOk()->assertSee('Còn 2 lượt')->assertSee('Gửi lượt nộp 2')
            ->assertSee('Bổ sung mục tiêu theo biên bản')->assertDontSee('Chỉ cán bộ được đọc');
    }

    public function test_statistics_uses_accepted_proposal_classifications_without_exposing_internal_versions(): void
    {
        [$project, $request, $staff] = $this->fixture();
        $baseline = $project->documents()->findOrFail($request->baseline_document_id);
        $baseline->update(['product_classifications' => [['type' => 'domestic_article', 'quantity' => 1]]]);
        $this->actingAs($project->principalStudent)->post($this->submitUrl($project, $request), $this->proposal() + [
            'product_classifications' => [['type' => 'prototype', 'quantity' => 2]],
        ])->assertSessionHasNoErrors();
        $submission = $request->submissions()->sole();
        $this->assertSame('prototype', $submission->document->product_classifications[0]['type']);
        $this->assertSame('domestic_article', $baseline->fresh()->product_classifications[0]['type']);
        $resolver = app(\App\Services\Projects\ProposalClassifications::class);
        $projects = $project->newCollection([$project]);
        $this->assertSame('domestic_article', $resolver->forProjects($projects, UserRole::SchoolStaff)[$project->id][0]['type']);
        $this->actingAs($staff)->post($this->inspectUrl($project, $request, $submission), $this->inspection())
            ->assertSessionHasNoErrors();
        $this->assertSame('prototype', $resolver->forProjects($projects, UserRole::SchoolStaff)[$project->id][0]['type']);
        $this->assertNull($resolver->forProjects($projects, UserRole::Lecturer)[$project->id]);
    }

    public function test_member_outsider_and_lecturer_keep_existing_access_boundaries(): void
    {
        [$project, $request] = $this->fixture();
        $member = $this->account(UserRole::Student);
        $project->members()->create(['user_id' => $member->id, 'name' => $member->name, 'email' => $member->email]);
        $this->actingAs($member)->get(route('student.projects.index'))->assertOk()->assertSee($project->title);
        foreach ([$member, $this->account(UserRole::Student)] as $student) {
            $this->actingAs($student)->get(route('student.projects.show', $project))->assertNotFound();
            $this->post($this->submitUrl($project, $request), $this->proposal())->assertForbidden();
        }
        $this->actingAs($project->supervisorLecturer)->post($this->submitUrl($project, $request), $this->proposal())->assertForbidden();
        $this->assertDatabaseCount('project_post_review_submissions', 0);
    }

    public function test_pending_history_does_not_block_a_published_request_and_a_newer_published_basis_does(): void
    {
        [$project, $request, $staff] = $this->fixture(published: false);
        $this->actingAs($project->principalStudent)->post($this->submitUrl($project, $request), $this->proposal())
            ->assertSessionHasErrors('post_review_submission');
        $request->update(['published_at' => now(), 'published_by_user_id' => $staff->id, 'due_at' => now()->subMinute()]);
        $this->post($this->submitUrl($project, $request), $this->proposal())->assertSessionHasErrors('post_review_submission');

        $request->update(['due_at' => now()->addDay()]);
        $this->post($this->submitUrl($project, $request), $this->proposal())->assertRedirect();
        $submission = $request->submissions()->sole();
        $this->reviewResult($project, $staff, version: 2, publish: false);
        $this->get(route('student.projects.show', $project))->assertOk()->assertSee('Hồ sơ đang chờ cán bộ kiểm tra.');
        $this->actingAs($staff)->get(route('school-staff.projects.index', ['awaiting_inspection' => 1]))
            ->assertOk()->assertSee($project->title);
        $this->reviewResult($project, $staff, version: 3, publish: true);
        $this->actingAs($project->principalStudent)->get(route('student.projects.show', $project))->assertOk()->assertSee('căn cứ công bố của yêu cầu không còn hiện hành')
            ->assertDontSee('Gửi lượt nộp 2');
        $this->post($this->submitUrl($project, $request), $this->proposal(2))->assertSessionHasErrors('post_review_submission');
        $this->actingAs($staff)->post($this->inspectUrl($project, $request, $submission), $this->inspection())
            ->assertSessionHasErrors('post_review_inspection');
        $this->assertNull($submission->inspection);
    }

    public function test_three_attempts_preserve_history_and_exhaust_the_round_even_on_a_replay(): void
    {
        [$project, $request, $staff] = $this->fixture();
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->actingAs($project->principalStudent)->post($this->submitUrl($project, $request), $this->proposal($attempt))
                ->assertRedirect()->assertSessionHasNoErrors();
            $this->post($this->submitUrl($project, $request), $this->proposal($attempt))
                ->assertSessionHasErrors('post_review_submission');
            $submission = $request->submissions()->where('attempt_number', $attempt)->sole();
            $this->actingAs($staff)->post($this->inspectUrl($project, $request, $submission), $this->inspection('reject', '0'))
                ->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame($attempt < 3 ? PostReviewInspectionOutcome::Returned : PostReviewInspectionOutcome::Unresolved,
                $submission->inspection->outcome);
        }
        $this->actingAs($project->principalStudent)->post($this->submitUrl($project, $request), $this->proposal(4))
            ->assertSessionHasErrors('expected_attempt');
        $this->post($this->submitUrl($project, $request), $this->proposal(3))->assertSessionHasErrors('post_review_submission');
        $this->assertSame([1, 2, 3], $request->submissions()->orderBy('attempt_number')->pluck('attempt_number')->all());
        $this->assertDatabaseCount('project_document_contents', 3);
        $this->assertDatabaseCount('project_post_review_inspections', 3);
        $this->assertSame(ProjectStatus::Received, $project->fresh()->status);
        $this->get(route('student.projects.show', $project))->assertOk()->assertSee('Còn 0 lượt')->assertSee('proposal-1.pdf');
    }

    public function test_replacement_preserves_the_round_budget_and_cannot_receive_submissions_on_the_old_request(): void
    {
        [$project, $old, $staff] = $this->fixture();
        $this->actingAs($project->principalStudent)->post($this->submitUrl($project, $old), $this->proposal())->assertRedirect();
        $result = $this->reviewResult($project, $staff, version: 2);
        $minute = $this->minute($result, $staff);
        $this->actingAs($staff)->post(route('school-staff.projects.post-review-requests.replace', [$project, $old]), [
            'project_review_minute_id' => $minute->id, 'instructions' => 'Nội dung đã cập nhật',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $new = $old->replacement()->sole();
        $this->post(route('school-staff.projects.post-review-requests.publish', [$project, $new]))->assertRedirect();
        $this->actingAs($project->principalStudent)->get(route('student.projects.show', $project))
            ->assertOk()->assertSee('Còn 2 lượt')->assertSee('proposal-1.pdf');
        $this->post($this->submitUrl($project, $old), $this->proposal(2))->assertSessionHasErrors('post_review_submission');
        $this->post($this->submitUrl($project, $new), $this->proposal())->assertSessionHasErrors('post_review_submission');
        $this->post($this->submitUrl($project, $new), $this->proposal(2))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, $new->submissions()->sole()->attempt_number);
        $this->assertSame(1, $old->submissions()->sole()->attempt_number);
        $this->assertDatabaseCount('project_post_review_submissions', 2);
    }

    public function test_acceptance_requires_matching_content_and_inspections_are_immutable(): void
    {
        [$project, $request, $staff] = $this->fixture();
        $this->actingAs($project->principalStudent)->post($this->submitUrl($project, $request), $this->proposal())->assertRedirect();
        $submission = $request->submissions()->sole();
        $url = $this->inspectUrl($project, $request, $submission);
        $this->actingAs($staff)->post($url, $this->inspection('accept', '0'))->assertSessionHasErrors('content_matches_file');
        $this->post($url, ['decision' => 'reject', 'content_matches_file' => '1'])->assertSessionHasErrors('discrepancy_note');
        [$other, $otherRequest] = $this->fixture();
        $this->post($this->inspectUrl($other, $otherRequest, $submission), $this->inspection())->assertNotFound();
        $this->assertDatabaseCount('project_post_review_inspections', 0);
        $this->post($url, $this->inspection())->assertRedirect()->assertSessionHasNoErrors();
        $this->post($url, $this->inspection('reject', '0'))->assertSessionHasErrors('post_review_inspection');
        $this->assertDatabaseCount('project_post_review_inspections', 1);
        $this->assertSame(PostReviewInspectionOutcome::Accepted, $submission->inspection->outcome);
        $this->assertSame(ProjectStatus::Received, $project->fresh()->status);
        $this->actingAs($project->principalStudent)->get(route('student.projects.show', $project))
            ->assertOk()->assertSee('Đã xác nhận hoàn thiện')->assertDontSee('Gửi lượt nộp 2');
    }

    public function test_staff_can_record_noncompliance_after_deadline_without_reopening_submission(): void
    {
        [$project, $request, $staff] = $this->fixture();
        $this->actingAs($project->principalStudent)->post($this->submitUrl($project, $request), $this->proposal())->assertRedirect();
        $this->travel(2)->days();
        $submission = $request->submissions()->sole();
        $this->actingAs($staff)->post($this->inspectUrl($project, $request, $submission), $this->inspection('reject', '0'))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(PostReviewInspectionOutcome::Unresolved, $submission->inspection->outcome);
        $this->assertSame('Bổ sung mục tiêu theo biên bản', $submission->inspection->discrepancy_note);
        $this->actingAs($project->principalStudent)->post($this->submitUrl($project, $request), $this->proposal(2))
            ->assertSessionHasErrors('post_review_submission');
        $this->assertSame(ProjectStatus::Received, $project->fresh()->status);
    }

    public function test_validation_failure_and_rolled_back_write_do_not_use_an_attempt_or_leave_a_file(): void
    {
        [$project, $request] = $this->fixture();
        $this->actingAs($project->principalStudent);
        $url = $this->submitUrl($project, $request);
        $this->post($url, array_replace($this->proposal(), ['research_field' => '']))->assertSessionHasErrors('research_field');
        ProjectDocumentContent::creating(fn () => throw new RuntimeException('simulated snapshot failure'));
        try {
            $this->post($url, $this->proposal())->assertServerError();
        } finally {
            ProjectDocumentContent::flushEventListeners();
        }
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertDatabaseCount('project_documents', 1);
        $this->assertDatabaseCount('project_document_contents', 0);
        $this->assertDatabaseCount('project_post_review_submissions', 0);
        $this->assertDatabaseCount('notifications', 0);
        $this->post($url, $this->proposal())->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, $request->submissions()->sole()->attempt_number);
    }

    public function test_storage_failure_does_not_write_database_metadata(): void
    {
        [$project, $request] = $this->fixture();
        $actualDisk = Storage::disk('local');
        $disk = \Mockery::mock($actualDisk)->makePartial();
        $disk->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::set('local', $disk);
        $this->actingAs($project->principalStudent)->post($this->submitUrl($project, $request), $this->proposal())
            ->assertSessionHasErrors('proposal_file');
        $this->assertDatabaseCount('project_documents', 1);
        $this->assertDatabaseCount('project_post_review_submissions', 0);
        $this->assertSame([], $actualDisk->allFiles());
    }

    public function test_no_completion_required_records_staff_basis_per_result_without_promoting_project(): void
    {
        [$project, $request, $staff] = $this->fixture();
        $this->actingAs($staff)->post(route('school-staff.projects.post-review-completion.not-required', [$project, $request->basisReviewResult]), [
            'basis' => 'Đang có yêu cầu cho cùng kết quả',
        ])->assertSessionHasErrors('post_review_basis');
        $result = $this->reviewResult($project, $staff, version: 2);
        $url = route('school-staff.projects.post-review-completion.not-required', [$project, $result]);
        $this->post($url, ['basis' => 'Biên bản hội đồng xác nhận không cần chỉnh sửa'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post($url, ['basis' => 'Không ghi đè căn cứ'])->assertSessionHasErrors('post_review_basis');
        $this->assertSame($staff->id, $result->publication->completion_not_required_by_user_id);
        $this->assertSame('Biên bản hội đồng xác nhận không cần chỉnh sửa', $result->publication->completion_not_required_basis);
        $this->assertSame(ProjectStatus::Received, $project->fresh()->status);
        $this->actingAs($project->principalStudent)->get(route('student.projects.show', $project))
            ->assertOk()->assertSee('không yêu cầu hoàn thiện')->assertDontSee('Biên bản hội đồng xác nhận không cần chỉnh sửa');
    }

    private function fixture(bool $published = true): array
    {
        $student = $this->account(UserRole::Student);
        $staff = $this->account(UserRole::SchoolStaff);
        $project = Project::create([
            'title' => 'Hồ sơ hoàn thiện thử nghiệm '.$student->id,
            'principal_student_id' => $student->id,
            'supervisor_lecturer_id' => $this->account(UserRole::Lecturer)->id,
            'status' => ProjectStatus::Received,
            'submitted_at' => now(),
        ]);
        $document = $project->documents()->create([
            'uploaded_by_user_id' => $student->id, 'original_name' => 'basis.pdf',
            'stored_path' => 'test-only/'.Str::uuid().'.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 150, 'version_number' => 1,
        ]);
        $result = $this->reviewResult($project, $staff);
        $request = $project->postReviewRequests()->create([
            'basis_review_result_id' => $result->id, 'baseline_document_id' => $document->id,
            'project_review_minute_id' => $this->minute($result, $staff)->id,
            'instructions' => 'Cập nhật thuyết minh theo yêu cầu hội đồng',
            'round_number' => 1, 'revision_number' => 1, 'created_by_user_id' => $staff->id,
            'published_at' => $published ? now() : null, 'published_by_user_id' => $published ? $staff->id : null,
            'due_at' => now()->addDay(),
        ]);

        return [$project, $request, $staff];
    }

    private function account(UserRole $role): User
    {
        return User::factory()->create(['role' => $role, 'approved_at' => $role === UserRole::Lecturer ? now() : null]);
    }

    private function reviewResult(Project $project, User $staff, int $version = 1, bool $publish = true): ProjectReviewResult
    {
        $record = $project->reviewResults()->create([
            'version_number' => $version, 'outcome' => ReviewOutcome::Passed, 'reviewed_on' => today(),
            'reviewed_document_id' => $project->documents()->oldest('version_number')->firstOrFail()->id,
            'recorded_by_user_id' => $staff->id, 'recorded_at' => now(),
            'source_reference' => 'Căn cứ nội bộ thử nghiệm', 'conclusion' => 'Kết quả thử nghiệm',
        ]);
        if ($publish) {
            $record->publication()->create(['published_by_user_id' => $staff->id, 'published_at' => now()]);
        }

        return $record;
    }

    private function minute(ProjectReviewResult $result, User $staff): ProjectReviewMinute
    {
        $minute = ProjectReviewMinute::create([
            'original_name' => 'minute.pdf', 'stored_path' => 'test-only/'.Str::uuid().'.pdf',
            'mime_type' => 'application/pdf', 'size_bytes' => 100, 'recorded_by_user_id' => $staff->id, 'recorded_at' => now(),
        ]);
        $result->minuteLinks()->create(['project_review_minute_id' => $minute->id, 'linked_by_user_id' => $staff->id, 'linked_at' => now()]);

        return $minute;
    }

    private function proposal(int $attempt = 1): array
    {
        return [
            'expected_attempt' => $attempt, 'declared_title' => 'Tên đề tài trong bản khai',
            'research_field' => 'Khoa học dữ liệu', 'objectives' => 'Mục tiêu lượt '.$attempt,
            'research_methods' => 'Phương pháp thử nghiệm', 'expected_products' => 'Báo cáo',
            'proposal_file' => UploadedFile::fake()->create('proposal-'.$attempt.'.pdf', 50, 'application/pdf'),
        ];
    }

    private function inspection(string $decision = 'accept', string $matches = '1'): array
    {
        return ['decision' => $decision, 'content_matches_file' => $matches,
            'discrepancy_note' => 'Bổ sung mục tiêu theo biên bản', 'internal_note' => 'Chỉ cán bộ được đọc'];
    }

    private function submitUrl(Project $project, ProjectPostReviewRequest $request): string
    {
        return route('student.projects.post-review-submissions.store', [$project, $request]);
    }

    private function inspectUrl(Project $project, ProjectPostReviewRequest $request, ProjectPostReviewSubmission $submission): string
    {
        return route('school-staff.projects.post-review-submissions.inspect', [$project, $request, $submission]);
    }
}
