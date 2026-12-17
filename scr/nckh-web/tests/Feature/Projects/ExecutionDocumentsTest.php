<?php

namespace Tests\Feature\Projects;

use App\Enums\PostReviewInspectionOutcome;
use App\Enums\ProjectStatus;
use App\Enums\ReviewOutcome;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectContract;
use App\Models\ProjectDecision;
use App\Models\ProjectDocument;
use App\Models\ProjectReviewMinute;
use App\Models\User;
use App\Services\Notifications\InAppNotificationPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class ExecutionDocumentsTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;
    private Project $project;
    private const DECISION = 'execution.decisions.';
    private const CONTRACT = 'execution.contracts.';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo(now()->setDate(2026, 12, 16)->setTime(10, 0));
        $this->staff = $this->account(UserRole::SchoolStaff);
        $this->project = $this->fixture();
    }

    public function test_multi_project_decision_and_publication_are_scoped_to_each_project(): void
    {
        $other = $this->fixture();
        $this->actingAs($this->staff)->get(route(self::DECISION.'create'))->assertOk()->assertSee($other->title);
        $decision = $this->recordDecision([$this->project, $other]);
        $link = $this->project->assignmentLinks()->sole();
        $otherLink = $other->assignmentLinks()->sole();
        $this->assertSame($decision->id, $otherLink->project_decision_id);
        $this->assertSame($this->project->documents()->sole()->id, $link->approved_document_id);
        $this->assertSame('2027-05-31', $link->assigned_due_on->toDateString());
        Storage::disk('local')->assertExists($decision->stored_path);

        $url = route(self::DECISION.'publish', [$this->project, $link]);
        $this->post($url)->assertSessionHasErrors('confirm_release');
        $this->post($url, ['confirm_release' => '1'])->assertSessionHasNoErrors();
        $this->post($url, ['confirm_release' => '1'])->assertSessionHasErrors('execution');
        $this->assertNull($otherLink->fresh()->published_at);
        $this->assertNull($this->project->fresh()->lifecycle_stage);
        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseHas('notifications', ['type' => 'assignment_published', 'notifiable_id' => $this->project->supervisor_lecturer_id]);
        $this->actingAs($other->principalStudent)->get(route('execution.show', $other))
            ->assertOk()->assertDontSee($decision->decision_number);
        $this->get(route(self::DECISION.'download', [$other, $otherLink]))->assertNotFound();
        $otherUpdate = route(self::DECISION.'update', [$other, $otherLink]);
        $this->actingAs($this->staff)->get(route('execution.show', $other))->assertOk()->assertSeeText('Quyết định đã khóa')
            ->assertDontSee(route(self::DECISION.'edit', [$other, $otherLink]));
        $this->patch($otherUpdate, $this->decisionUpdateData([$other], ['subject' => 'Không được sửa']))
            ->assertSessionHasErrors('execution');
        $this->get(route(self::DECISION.'edit', [$other, $otherLink]))->assertConflict();
        $this->assertSame('Giao nhiệm vụ', $decision->refresh()->subject);
        $this->post(route(self::DECISION.'publish', [$other, $otherLink]), ['confirm_release' => 1])->assertSessionHasNoErrors();
        $this->assertNotNull($otherLink->refresh()->published_at);
        $this->assertDatabaseCount('notifications', 4);
        $this->actingAs($other->principalStudent)->get(route(self::DECISION.'download', [$other, $otherLink]))->assertDownload();
    }

    public function test_private_downloads_only_allow_staff_principal_and_approved_supervisor(): void
    {
        $this->recordDecision([$this->project]);
        $link = $this->project->assignmentLinks()->sole();
        $contract = $this->recordContract();
        $decisionUrl = route(self::DECISION.'download', [$this->project, $link]);
        $contractUrl = route(self::CONTRACT.'download', [$this->project, $contract]);
        $page = route('execution.show', $this->project);

        $this->actingAs($this->project->principalStudent)->get($contractUrl)->assertNotFound();
        $this->get($decisionUrl)->assertNotFound();
        $this->get($page)->assertOk()->assertDontSee($contract->contract_number);
        $this->actingAs($this->staff)->get($contractUrl)->assertDownload('contract.pdf');
        $this->publishBoth($link->id, $contract);
        $this->assertDatabaseCount('notifications', 4);
        $this->assertSame($this->staff->id, $contract->fresh()->published_by_user_id);

        foreach ([$this->project->principalStudent, $this->project->supervisorLecturer] as $allowed) {
            $this->actingAs($allowed)->get($page)->assertOk()
                ->assertSee($contract->contract_number)->assertDontSee($contract->stored_path);
            $this->get($decisionUrl)->assertDownload('decision.pdf');
            $this->get($contractUrl)->assertDownload('contract.pdf');
            $this->post(route(self::CONTRACT.'publish', [$this->project, $contract]), ['confirm_release' => 1])->assertForbidden();
        }

        $notice = $this->project->supervisorLecturer->notifications()->where('type', 'contract_published')->sole();
        $this->post(route('notifications.open', $notice))->assertRedirect($page);
        $this->get(route('execution.supervised'))->assertSee($this->project->title);

        $member = $this->account(UserRole::Student);
        $this->project->members()->create(['user_id' => $member->id, 'name' => $member->name, 'email' => $member->email]);
        foreach ([$member, $this->account(UserRole::Student), $this->account(UserRole::Lecturer), $this->account(UserRole::Admin)] as $denied) {
            $this->actingAs($denied)->get($page)->assertForbidden();
            $this->get($decisionUrl)->assertForbidden();
            $this->get($contractUrl)->assertForbidden();
        }
        $supervisor = $this->project->supervisorLecturer;
        $supervisor->forceFill(['approved_at' => null])->save();
        $this->actingAs($supervisor)->get($contractUrl)->assertForbidden();
        $unverified = User::factory()->unverified()->create(['role' => UserRole::Student]);
        $this->actingAs($unverified)->get($decisionUrl)->assertRedirect(route('verification.notice'));
    }

    public function test_cross_project_identifiers_and_wrong_file_or_document_type_are_rejected(): void
    {
        $other = $this->fixture();
        $this->recordDecision([$other]);
        $foreignLink = $other->assignmentLinks()->sole();
        $this->actingAs($this->staff)->post(route(self::CONTRACT.'store', $this->project), $this->contractData($foreignLink->id))
            ->assertSessionHasErrors('execution');
        $this->get(route(self::DECISION.'download', [$this->project, $foreignLink]))->assertNotFound();
        $this->post(route(self::DECISION.'publish', [$this->project, $foreignLink]), ['confirm_release' => 1])->assertNotFound();
        $invalid = $this->decisionData([$this->project]);
        $invalid['file'] = UploadedFile::fake()->create('bad.txt', 1, 'text/plain');
        $invalid['decision_type'] = 'council';
        $this->post(route(self::DECISION.'store'), $invalid)->assertSessionHasErrors(['file', 'decision_type']);
        $foreignLink->decision->update(['decision_type' => 'council']);
        $this->post(route(self::CONTRACT.'store', $other), $this->contractData($foreignLink->id))
            ->assertSessionHasErrors('execution');
        $this->get(route(self::DECISION.'download', [$other, $foreignLink]))->assertNotFound();
        $this->assertDatabaseCount('project_contracts', 0);
        $this->assertCount(1, Storage::disk('local')->allFiles('execution-documents'));
    }

    public function test_staff_edits_draft_metadata_in_place_and_keeps_original_files(): void
    {
        $other = $this->fixture();
        $outsider = $this->fixture();
        $decision = $this->recordDecision([$this->project, $other]);
        $link = $this->project->assignmentLinks()->sole();
        $contract = $this->recordContract();
        $decisionUrl = route(self::DECISION.'update', [$this->project, $link]);
        $contractUrl = route(self::CONTRACT.'update', [$this->project, $contract]);
        $files = Storage::disk('local')->allFiles('execution-documents');
        $decisionData = $this->decisionUpdateData([$this->project], [
            'subject' => 'Thông tin quyết định đã kiểm tra',
            'dates' => [$other->id => ['assigned_start_on' => '2026-12-16', 'assigned_due_on' => '2027-06-01']],
        ]);
        $contractData = $this->contractUpdateData($link->id, ['contract_title' => 'Thông tin hợp đồng đã kiểm tra']);

        $this->get(route(self::DECISION.'edit', [$this->project, $link]))->assertOk()
            ->assertSee($decision->original_name)->assertSeeText($other->title)
            ->assertDontSee('name="project_ids[]"', false);
        $this->get(route('execution.show', $this->project))->assertOk()->assertSeeText('Chỉnh sửa hợp đồng nội bộ');
        foreach ([$this->project->principalStudent, $this->project->supervisorLecturer, $this->account(UserRole::Admin)] as $actor) {
            $this->actingAs($actor)->patch($decisionUrl, $decisionData)->assertForbidden();
            $this->patch($contractUrl, $contractData)->assertForbidden();
        }
        $this->actingAs($this->staff)->patch(route(self::DECISION.'update', [$outsider, $link]), $decisionData)->assertNotFound();
        $this->patch(route(self::CONTRACT.'update', [$outsider, $contract]), $contractData)->assertNotFound();
        $this->patch($decisionUrl, ['dates' => [$outsider->id => ['assigned_start_on' => '2026-12-16']]] + $decisionData)
            ->assertSessionHasErrors('execution');
        $this->patch($decisionUrl, ['file' => UploadedFile::fake()->create('changed.pdf', 1, 'application/pdf')] + $decisionData)
            ->assertSessionHasErrors('file');
        $this->patch($contractUrl, ['assignment_link_id' => $link->id] + $contractData)
            ->assertSessionHasErrors('assignment_link_id');

        $this->patch($decisionUrl, $decisionData)->assertSessionHasNoErrors();
        $this->patch($contractUrl, $contractData)->assertSessionHasNoErrors();
        $this->assertSame($decision->id, ProjectDecision::sole()->id);
        $this->assertSame($contract->id, ProjectContract::sole()->id);
        $this->assertSame($decisionData['subject'], $decision->refresh()->subject);
        $this->assertSame($contractData['contract_title'], $contract->refresh()->contract_title);
        $this->assertSame('2027-05-31', $link->refresh()->assigned_due_on->toDateString());
        $this->assertSame('2027-06-01', $other->assignmentLinks()->sole()->assigned_due_on->toDateString());
        $this->assertSame($files, Storage::disk('local')->allFiles('execution-documents'));

        $this->publishBoth($link->id, $contract);
        $this->actingAs($this->project->principalStudent)->get(route('execution.show', $this->project))->assertOk()
            ->assertSeeText($decisionData['subject'])->assertSeeText($contractData['contract_title']);
    }

    public function test_published_documents_cannot_be_changed_replaced_or_deleted(): void
    {
        $decision = $this->recordDecision([$this->project]);
        $link = $this->project->assignmentLinks()->sole();
        $contract = $this->recordContract();
        $files = Storage::disk('local')->allFiles('execution-documents');
        $this->publishBoth($link->id, $contract);

        $decisionUrl = route(self::DECISION.'update', [$this->project, $link]);
        $contractUrl = route(self::CONTRACT.'update', [$this->project, $contract]);
        $this->get(route(self::DECISION.'create', ['replace' => $decision->id]))->assertNotFound();
        $this->get(route('execution.show', $this->project))->assertOk()
            ->assertDontSeeText('Thay thế quyết định')->assertDontSeeText('Thay thế hợp đồng')
            ->assertDontSeeText('Chỉnh sửa hợp đồng nội bộ')->assertSeeText('Hợp đồng đã khóa');
        $this->patch($decisionUrl, $this->decisionUpdateData([$this->project]))->assertSessionHasErrors('execution');
        $this->patch($contractUrl, $this->contractUpdateData($link->id))->assertSessionHasErrors('execution');
        $this->delete($decisionUrl)->assertStatus(405);
        $this->delete($contractUrl)->assertStatus(405);
        $this->post(route(self::DECISION.'store'), ['supersedes_decision_id' => $decision->id] + $this->decisionData([$this->project]))
            ->assertSessionHasErrors('supersedes_decision_id');
        $this->post(route(self::CONTRACT.'store', $this->project), ['supersedes_contract_id' => $contract->id] + $this->contractData($link->id))
            ->assertSessionHasErrors('supersedes_contract_id');
        $this->post(route(self::DECISION.'store'), $this->decisionData([$this->project]))->assertSessionHasErrors('execution');
        $this->post(route(self::CONTRACT.'store', $this->project), $this->contractData($link->id))->assertSessionHasErrors('execution');
        $this->assertDatabaseCount('project_decisions', 1);
        $this->assertDatabaseCount('project_contracts', 1);
        $this->assertSame($files, Storage::disk('local')->allFiles('execution-documents'));
    }

    public function test_historical_document_links_remain_readable_and_the_recorded_basis_is_preserved(): void
    {
        $original = $this->recordDecision([$this->project]);
        $oldLink = $this->project->assignmentLinks()->sole();
        $oldContract = $this->recordContract();
        $this->publishBoth($oldLink->id, $oldContract);
        $legacyDecision = $original->replicate()->forceFill([
            'decision_number' => 'QD-LICH-SU', 'stored_path' => 'execution-documents/legacy-decision.pdf',
            'supersedes_decision_id' => $original->id,
        ]);
        $legacyDecision->save();
        $legacyLink = $legacyDecision->links()->create($oldLink->only(['project_id', 'approved_document_id', 'assigned_start_on', 'assigned_due_on']));
        $legacyContract = $oldContract->replicate()->forceFill([
            'assignment_link_id' => $legacyLink->id, 'contract_number' => 'HD-LICH-SU', 'stored_path' => 'execution-documents/legacy-contract.pdf',
            'supersedes_contract_id' => $oldContract->id, 'published_at' => null, 'published_by_user_id' => null,
        ]);
        $legacyContract->save();
        Storage::disk('local')->put($legacyDecision->stored_path, 'legacy decision');
        Storage::disk('local')->put($legacyContract->stored_path, 'legacy contract');

        $this->actingAs($this->project->principalStudent)->get(route(self::DECISION.'download', [$this->project, $oldLink]))->assertDownload();
        $this->get(route(self::CONTRACT.'download', [$this->project, $oldContract]))->assertDownload();
        $this->get(route(self::DECISION.'download', [$this->project, $legacyLink]))->assertNotFound();
        $this->get(route(self::CONTRACT.'download', [$this->project, $legacyContract]))->assertNotFound();
        $this->actingAs($this->staff)->post(route('execution.start', $this->project), $this->startData($legacyLink->id, $legacyContract->id))
            ->assertSessionHasNoErrors();
        $event = $this->project->lifecycleEvents()->sole();
        $this->assertSame($legacyLink->id, $event->assignment_link_id);
        $this->assertSame($legacyContract->id, $event->contract_id);
        Storage::disk('local')->assertExists([$original->stored_path, $oldContract->stored_path, $legacyDecision->stored_path, $legacyContract->stored_path]);
    }

    public function test_start_requires_both_current_documents_and_an_explained_date_conflict(): void
    {
        $this->actingAs($this->staff)->post(route('execution.start', $this->project), $this->startData(999, 999))
            ->assertSessionHasErrors('execution');
        $this->recordDecision([$this->project]);
        $link = $this->project->assignmentLinks()->sole();
        $this->post(route('execution.start', $this->project), $this->startData($link->id, 999))->assertSessionHasErrors('execution');
        $contract = $this->recordContract(['research_due_on' => '2027-06-30']);
        $this->assertNull($this->project->fresh()->lifecycle_stage);
        $start = $this->startData($link->id, $contract->id);
        $this->post(route('execution.start', $this->project), $start)->assertSessionHasErrors('execution');
        $this->post(route('execution.start', $this->project), array_replace($start, [
            'current_due_on' => '2027-07-01', 'reason' => 'Căn cứ hợp đồng',
        ]))->assertSessionHasErrors('execution');
        $start['reason'] = 'Chọn hạn theo quyết định giao nhiệm vụ.';
        $this->post(route('execution.start', $this->project), $start)->assertSessionHasNoErrors();
        $this->post(route('execution.start', $this->project), $start)->assertSessionHasErrors('execution');
        $event = $this->project->lifecycleEvents()->sole();
        $this->assertSame('execution_started', $event->event_type);
        $this->assertNull($event->from_stage);
        $this->assertSame($link->id, $event->assignment_link_id);
        $this->assertSame($contract->id, $event->contract_id);
        $this->assertSame($start['review_result_id'], $event->review_result_id);
        $this->assertNull($event->inspection_id);
        $this->assertSame($start['reason'], $event->reason);
        $this->assertSame('in_progress', $this->project->fresh()->lifecycle_stage);
        $this->assertSame(ProjectStatus::Received, $this->project->fresh()->status);
        $this->assertSame('2027-05-31', $this->project->fresh()->original_due_on->toDateString());
        $this->assertDatabaseCount('notifications', 2);
        $this->get(route('execution.show', $this->project))->assertOk()->assertSee('Đã xác nhận cho phép thực hiện');
        $this->patch(route(self::DECISION.'update', [$this->project, $link]), $this->decisionUpdateData([$this->project]))
            ->assertSessionHasErrors('execution');
        $this->patch(route(self::CONTRACT.'update', [$this->project, $contract]), $this->contractUpdateData($link->id))
            ->assertSessionHasErrors('execution');
        $this->publishBoth($link->id, $contract);
    }

    public function test_accepted_revision_remains_the_basis_with_unpublished_legacy_history(): void
    {
        $result = $this->project->reviewResults()->sole();
        $result->publication->forceFill(['completion_not_required_at' => null])->save();
        $minute = ProjectReviewMinute::create([
            'original_name' => 'minute.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 10,
            'stored_path' => 'test/minute.pdf', 'recorded_by_user_id' => $this->staff->id, 'recorded_at' => now(),
        ]);
        $result->minuteLinks()->create(['project_review_minute_id' => $minute->id, 'linked_by_user_id' => $this->staff->id, 'linked_at' => now()]);
        $request = $this->project->postReviewRequests()->create([
            'basis_review_result_id' => $result->id, 'baseline_document_id' => $result->reviewed_document_id,
            'project_review_minute_id' => $minute->id, 'round_number' => 1, 'revision_number' => 1,
            'created_by_user_id' => $this->staff->id, 'instructions' => 'Hoàn thiện', 'published_at' => now(),
            'published_by_user_id' => $this->staff->id,
        ]);
        $document = $this->proposal($this->project, 2);
        $submission = $request->submissions()->create([
            'project_document_id' => $document->id, 'submitted_by_user_id' => $this->project->principal_student_id,
            'submitted_at' => now(), 'attempt_number' => 1,
        ]);
        $this->actingAs($this->staff)->post(route(self::DECISION.'store'), $this->decisionData([$this->project]))
            ->assertSessionHasErrors('execution');
        $inspection = $submission->inspection()->create([
            'checked_by_user_id' => $this->staff->id, 'checked_at' => now(), 'content_matches_file' => true,
            'outcome' => PostReviewInspectionOutcome::Accepted,
        ]);
        $this->recordDecision([$this->project]);
        $link = $this->project->assignmentLinks()->sole();
        $this->assertSame($document->id, $link->approved_document_id);
        $contract = $this->recordContract();
        $correction = $result->replicate();
        $correction->version_number = 2;
        $correction->save();
        $start = $this->startData($link->id, $contract->id);
        $link->update(['approved_document_id' => $result->reviewed_document_id]);
        $this->post(route('execution.start', $this->project), $start)->assertSessionHasErrors('execution');
        $link->update(['approved_document_id' => $document->id]);
        $this->post(route('execution.start', $this->project), $start)->assertSessionHasNoErrors();
        $this->assertSame($inspection->id, $this->project->lifecycleEvents()->sole()->inspection_id);
    }

    public function test_notification_failure_rolls_back_publication_and_start(): void
    {
        $this->recordDecision([$this->project]);
        $link = $this->project->assignmentLinks()->sole();
        $contract = $this->recordContract();
        $publisher = $this->mock(InAppNotificationPublisher::class);
        $publisher->shouldReceive('toPrincipal')->twice()->andThrow(new RuntimeException('Simulated notification failure'));
        $this->post(route(self::DECISION.'publish', [$this->project, $link]), ['confirm_release' => 1])->assertServerError();
        $this->post(route('execution.start', $this->project), $this->startData($link->id, $contract->id))->assertServerError();
        $this->assertNull($link->fresh()->published_at);
        $this->assertNull($this->project->fresh()->lifecycle_stage);
        $this->assertDatabaseCount('project_lifecycle_events', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    private function account(UserRole $role): User
    {
        return User::factory()->create(['role' => $role, 'approved_at' => $role === UserRole::Lecturer ? now() : null]);
    }

    private function fixture(): Project
    {
        $project = Project::create([
            'title' => 'Đề tài '.Str::random(10), 'principal_student_id' => $this->account(UserRole::Student)->id,
            'supervisor_lecturer_id' => $this->account(UserRole::Lecturer)->id, 'status' => ProjectStatus::Received, 'submitted_at' => now(),
        ]);
        $result = $project->reviewResults()->create([
            'version_number' => 1, 'outcome' => ReviewOutcome::Passed, 'reviewed_on' => today(),
            'reviewed_document_id' => $this->proposal($project, 1)->id, 'recorded_by_user_id' => $this->staff->id,
            'recorded_at' => now(), 'source_reference' => 'Hội đồng', 'conclusion' => 'Đạt',
        ]);
        $result->publication()->create(['published_by_user_id' => $this->staff->id, 'published_at' => now()])
            ->forceFill(['completion_not_required_at' => now(), 'completion_not_required_by_user_id' => $this->staff->id,
                'completion_not_required_basis' => 'Biên bản hội đồng'])->save();

        return $project;
    }

    private function proposal(Project $project, int $version): ProjectDocument
    {
        return $project->documents()->create([
            'uploaded_by_user_id' => $project->principal_student_id, 'version_number' => $version,
            'original_name' => 'thuyet-minh.pdf', 'stored_path' => 'test/'.Str::uuid().'.pdf',
            'mime_type' => 'application/pdf', 'size_bytes' => 10,
        ]);
    }

    private function decisionData(array $projects): array
    {
        return [
            'project_ids' => array_map(fn (Project $project) => $project->id, $projects),
            'dates' => [$projects[0]->id => ['assigned_start_on' => '2026-12-16', 'assigned_due_on' => '2027-05-31']],
            'decision_number' => 'QD-01', 'subject' => 'Giao nhiệm vụ', 'issuing_authority' => 'Trường',
            'issued_on' => '2026-12-15', 'file' => UploadedFile::fake()->create('decision.pdf', 1, 'application/pdf'),
        ];
    }

    private function contractData(int $linkId): array
    {
        return ['assignment_link_id' => $linkId, 'contract_number' => 'HD-01', 'contract_title' => 'Hợp đồng',
            'signed_on' => '2026-12-15', 'research_start_on' => '2026-12-16', 'research_due_on' => '2027-05-31',
            'file' => UploadedFile::fake()->create('contract.pdf', 1, 'application/pdf')];
    }

    private function decisionUpdateData(array $projects, array $fields = []): array
    {
        return $fields + Arr::except($this->decisionData($projects), ['project_ids', 'file', 'dates']);
    }

    private function contractUpdateData(int $linkId, array $fields = []): array
    {
        return $fields + Arr::except($this->contractData($linkId), ['assignment_link_id', 'file']);
    }

    private function recordDecision(array $projects, array $patch = []): ProjectDecision
    {
        $this->actingAs($this->staff)->post(route(self::DECISION.'store'), array_replace($this->decisionData($projects), $patch))
            ->assertSessionHasNoErrors()->assertRedirect(route('execution.show', $projects[0]));

        return ProjectDecision::latest('id')->firstOrFail();
    }

    private function recordContract(array $patch = []): ProjectContract
    {
        $link = $this->project->assignmentLinks()->latest('id')->firstOrFail();
        $this->post(route(self::CONTRACT.'store', $this->project), array_replace($this->contractData($link->id), $patch))
            ->assertSessionHasNoErrors()->assertRedirect(route('execution.show', $this->project));

        return $this->project->contracts()->latest('id')->firstOrFail();
    }

    private function startData(int $link, int $contract): array
    {
        return ['assignment_link_id' => $link, 'contract_id' => $contract,
            'review_result_id' => $this->project->reviewResults()->oldest('id')->value('id'),
            'execution_started_on' => '2026-12-16', 'current_due_on' => '2027-05-31'];
    }

    private function publishBoth(int $link, ProjectContract $contract): void
    {
        $this->actingAs($this->staff)->post(route(self::DECISION.'publish', [$this->project, $link]), ['confirm_release' => 1])
            ->assertSessionHasNoErrors();
        $this->post(route(self::CONTRACT.'publish', [$this->project, $contract]), ['confirm_release' => 1])->assertSessionHasNoErrors();
    }
}
