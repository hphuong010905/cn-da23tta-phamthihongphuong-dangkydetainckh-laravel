<?php

namespace Tests\Feature\Projects;

use App\Enums\ProjectStatus;
use App\Enums\ReviewOutcome;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectPostReviewRequest;
use App\Models\ProjectReviewMinute;
use App\Models\ProjectReviewMinuteResult;
use App\Models\ProjectReviewResult;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class Be04cDataLayerTest extends TestCase
{
    use RefreshDatabase;

    public function test_six_additive_tables_exist_without_financial_columns(): void
    {
        $columns = [
            'project_review_minutes' => ['reference_code', 'stored_path', 'recorded_by_user_id'],
            'project_review_minute_results' => ['project_review_minute_id', 'project_review_result_id'],
            'project_post_review_requests' => ['project_id', 'basis_review_result_id', 'round_number', 'revision_number', 'superseded_at', 'supersedes_request_id', 'published_at'],
            'project_post_review_submissions' => ['project_post_review_request_id', 'project_document_id', 'attempt_number'],
            'project_post_review_inspections' => ['project_post_review_submission_id', 'content_matches_file', 'outcome'],
            'project_document_contents' => ['project_document_id', 'objectives', 'research_methods', 'expected_products'],
        ];

        foreach ($columns as $table => $expected) {
            $this->assertTrue(Schema::hasTable($table), $table);
            $this->assertTrue(Schema::hasColumns($table, $expected), $table);
            foreach (Schema::getColumnListing($table) as $column) {
                $this->assertDoesNotMatchRegularExpression('/budget|funding|cost|expense|payment|kinh_phi/i', $column);
            }
        }
    }

    public function test_lookup_and_uniqueness_indexes_are_present(): void
    {
        $indexes = [
            'project_review_minutes' => ['prm_stored_path_unique', 'prm_recorded_at_idx'],
            'project_review_minute_results' => ['prmr_minute_result_unique', 'prmr_result_idx'],
            'project_post_review_requests' => ['ppr_project_round_revision_unique', 'ppr_supersedes_unique', 'ppr_project_published_idx', 'ppr_due_at_idx'],
            'project_post_review_submissions' => ['pprs_request_attempt_unique', 'pprs_document_unique', 'pprs_submitted_at_idx'],
            'project_post_review_inspections' => ['ppri_submission_unique', 'ppri_checked_at_idx'],
            'project_document_contents' => ['pdc_document_unique'],
        ];

        foreach ($indexes as $table => $expected) {
            $actual = array_column(Schema::getIndexes($table), 'name');
            foreach ($expected as $index) {
                $this->assertContains($index, $actual, $table);
            }
        }
    }

    public function test_foreign_keys_point_to_the_existing_owner_tables(): void
    {
        $expected = [
            'project_review_minutes' => [
                'recorded_by_user_id' => 'users',
            ],
            'project_review_minute_results' => [
                'project_review_minute_id' => 'project_review_minutes',
                'project_review_result_id' => 'project_review_results',
                'linked_by_user_id' => 'users',
            ],
            'project_post_review_requests' => [
                'project_id' => 'projects',
                'basis_review_result_id' => 'project_review_results',
                'baseline_document_id' => 'project_documents',
                'project_review_minute_id' => 'project_review_minutes',
                'created_by_user_id' => 'users',
                'published_by_user_id' => 'users',
                'superseded_by_user_id' => 'users',
                'supersedes_request_id' => 'project_post_review_requests',
            ],
            'project_post_review_submissions' => [
                'project_post_review_request_id' => 'project_post_review_requests',
                'project_document_id' => 'project_documents',
                'submitted_by_user_id' => 'users',
            ],
            'project_post_review_inspections' => [
                'project_post_review_submission_id' => 'project_post_review_submissions',
                'checked_by_user_id' => 'users',
            ],
            'project_document_contents' => [
                'project_document_id' => 'project_documents',
                'entered_by_user_id' => 'users',
            ],
        ];

        foreach ($expected as $table => $targets) {
            $actual = [];
            foreach (Schema::getForeignKeys($table) as $foreignKey) {
                $actual[$foreignKey['columns'][0]] = $foreignKey['foreign_table'];
            }
            ksort($targets);
            ksort($actual);
            $this->assertSame($targets, $actual, $table);
        }
    }

    public function test_a_minute_can_link_results_from_different_projects_without_duplicate_files(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $first = $this->reviewResult($this->project());
        $second = $this->reviewResult($this->project());
        $minute = $this->minute($staff);

        $minute->resultLinks()->create($this->linkData($first, $staff));
        $minute->resultLinks()->create($this->linkData($second, $staff));

        $this->assertSame(2, $minute->resultLinks()->count());
        $this->assertSame($minute->id, $first->project->reviewMinuteLinks()->sole()->minute->id);
        $this->assertSame($minute->id, $second->minuteLinks()->sole()->minute->id);
        $this->assertSame($first->id, $minute->resultLinks()->orderBy('id')->firstOrFail()->result->id);
        $this->assertSame($staff->id, $minute->recordedBy->id);
        $this->assertArrayNotHasKey('stored_path', $minute->toArray());
    }

    public function test_the_same_minute_result_pair_cannot_be_linked_twice(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $minute = $this->minute($staff);
        $data = $this->linkData($this->reviewResult($this->project()), $staff);
        $minute->resultLinks()->create($data);

        $this->expectException(QueryException::class);
        $minute->resultLinks()->create($data);
    }

    public function test_request_relations_nullable_fields_and_project_round_uniqueness(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project();
        $document = $this->document($project);
        $result = $this->reviewResult($project);
        $minute = $this->minute($staff);
        $minute->resultLinks()->create($this->linkData($result, $staff));
        $request = $this->request($project, $result, $document, $staff, [
            'project_review_minute_id' => $minute->id,
        ]);

        $this->assertSame($project->id, $request->project->id);
        $this->assertSame($result->id, $request->basisReviewResult->id);
        $this->assertSame($document->id, $request->baselineDocument->id);
        $this->assertSame($minute->id, $request->reviewMinute->id);
        $this->assertSame($staff->id, $request->createdBy->id);
        $this->assertSame($request->id, $project->postReviewRequests()->sole()->id);
        $this->assertSame($request->id, $result->postReviewRequests()->sole()->id);
        $this->assertNull($request->due_at);
        $this->assertNull($request->published_at);
        $this->assertNull($request->published_by_user_id);

        $this->expectException(QueryException::class);
        $this->request($project, $result, $document, $staff);
    }

    public function test_a_request_accepts_distinct_attempt_numbers_but_never_reuses_one(): void
    {
        [$request, $project, $student] = $this->submissionFixture();
        $request->submissions()->create($this->submissionData($this->document($project, 2), $student) + ['attempt_number' => 1]);
        $request->submissions()->create($this->submissionData($this->document($project, 3), $student) + ['attempt_number' => 2]);
        $this->assertSame([1, 2], $request->submissions()->orderBy('attempt_number')->pluck('attempt_number')->all());

        $this->expectException(QueryException::class);
        $request->submissions()->create($this->submissionData($this->document($project, 4), $student) + ['attempt_number' => 2]);
    }

    public function test_one_document_cannot_be_used_by_two_submissions(): void
    {
        [$firstRequest, $project, $student, $staff, $result, $baseline] = $this->submissionFixture();
        $secondRequest = $this->request($project, $result, $baseline, $staff, ['round_number' => 2]);
        $document = $this->document($project, 2);
        $firstRequest->submissions()->create($this->submissionData($document, $student));

        $this->expectException(QueryException::class);
        $secondRequest->submissions()->create($this->submissionData($document, $student));
    }

    public function test_one_submission_cannot_have_two_inspections(): void
    {
        [$request, $project, $student, $staff] = $this->submissionFixture();
        $submission = $request->submissions()->create($this->submissionData($this->document($project, 2), $student));
        $submission->inspection()->create([
            'checked_by_user_id' => $staff->id,
            'checked_at' => now(),
            'content_matches_file' => null,
        ]);

        $this->assertNull($submission->inspection->content_matches_file);
        $this->assertSame($staff->id, $submission->inspection->checkedBy->id);

        $this->expectException(QueryException::class);
        $submission->inspection()->create([
            'checked_by_user_id' => $staff->id,
            'checked_at' => now(),
        ]);
    }

    public function test_content_is_a_snapshot_per_document_version_and_old_versions_stay_unchanged(): void
    {
        $project = $this->project();
        $student = $project->principalStudent;
        $firstDocument = $this->document($project);
        $secondDocument = $this->document($project, 2);

        $firstDocument->content()->create([
            'declared_title' => 'Đề tài thử nghiệm',
            'objectives' => 'Mục tiêu ban đầu giả lập',
            'research_methods' => 'Phương pháp ban đầu giả lập',
            'expected_products' => 'Sản phẩm ban đầu giả lập',
            'entered_by_user_id' => $student->id,
            'captured_at' => now(),
        ]);
        $secondDocument->content()->create([
            'declared_title' => 'Đề tài thử nghiệm',
            'research_field' => 'Lĩnh vực minh họa',
            'objectives' => 'Mục tiêu mới giả lập',
            'research_methods' => 'Phương pháp mới giả lập',
            'expected_products' => 'Sản phẩm mới giả lập',
            'entered_by_user_id' => $student->id,
            'captured_at' => now(),
        ]);

        $this->assertSame(1, $firstDocument->version_number);
        $this->assertSame(2, $secondDocument->version_number);
        $this->assertSame('Mục tiêu ban đầu giả lập', $firstDocument->fresh()->content->objectives);
        $this->assertSame('Mục tiêu mới giả lập', $secondDocument->fresh()->content->objectives);
        $this->assertSame($student->id, $secondDocument->content->enteredBy->id);
        $this->assertDatabaseCount('project_document_contents', 2);
    }

    public function test_one_document_cannot_have_two_content_snapshots(): void
    {
        $project = $this->project();
        $document = $this->document($project);
        $data = ['entered_by_user_id' => $project->principal_student_id, 'captured_at' => now()];
        $document->content()->create($data);

        $this->expectException(QueryException::class);
        $document->content()->create($data);
    }

    public function test_foreign_keys_reject_missing_parents_and_restrict_deleting_history(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $minute = $this->minute($staff);
        $result = $this->reviewResult($this->project());
        $minute->resultLinks()->create($this->linkData($result, $staff));

        try {
            ProjectReviewMinuteResult::create([
                'project_review_minute_id' => $minute->id,
                'project_review_result_id' => 999999,
                'linked_by_user_id' => $staff->id,
                'linked_at' => now(),
            ]);
            $this->fail('A missing result must violate its foreign key.');
        } catch (QueryException) {
            $this->assertDatabaseCount('project_review_minute_results', 1);
        }

        $this->expectException(QueryException::class);
        $minute->delete();
    }

    private function submissionFixture(): array
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project();
        $baseline = $this->document($project);
        $result = $this->reviewResult($project);
        $request = $this->request($project, $result, $baseline, $staff);

        return [$request, $project, $project->principalStudent, $staff, $result, $baseline];
    }

    private function user(UserRole $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    private function project(): Project
    {
        $student = $this->user(UserRole::Student);
        $lecturer = $this->user(UserRole::Lecturer);

        return Project::create([
            'principal_student_id' => $student->id,
            'supervisor_lecturer_id' => $lecturer->id,
            'title' => 'Đề tài thử nghiệm BE-04C',
            'status' => ProjectStatus::Received,
            'submitted_at' => now(),
        ]);
    }

    private function document(Project $project, int $version = 1): ProjectDocument
    {
        return $project->documents()->create([
            'uploaded_by_user_id' => $project->principal_student_id,
            'original_name' => 'thuyet-minh-gia-lap.pdf',
            'stored_path' => 'test-only/'.Str::uuid().'.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'version_number' => $version,
        ]);
    }

    private function reviewResult(Project $project): ProjectReviewResult
    {
        return $project->reviewResults()->create([
            'version_number' => 1,
            'reviewed_on' => today(),
            'outcome' => ReviewOutcome::Passed,
            'conclusion' => 'Kết quả giả lập',
            'source_reference' => 'Nguồn thử nghiệm',
            'recorded_by_user_id' => $this->user(UserRole::SchoolStaff)->id,
            'recorded_at' => now(),
        ]);
    }

    private function minute(User $staff): ProjectReviewMinute
    {
        return ProjectReviewMinute::create([
            'original_name' => 'bien-ban-gia-lap.pdf',
            'stored_path' => 'test-only/'.Str::uuid().'.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 2048,
            'recorded_by_user_id' => $staff->id,
            'recorded_at' => now(),
        ]);
    }

    private function linkData(ProjectReviewResult $result, User $staff): array
    {
        return [
            'project_review_result_id' => $result->id,
            'linked_by_user_id' => $staff->id,
            'linked_at' => now(),
        ];
    }

    private function request(Project $project, ProjectReviewResult $result, ProjectDocument $baseline, User $staff, array $overrides = []): ProjectPostReviewRequest
    {
        return $project->postReviewRequests()->create(array_replace([
            'basis_review_result_id' => $result->id,
            'baseline_document_id' => $baseline->id,
            'round_number' => 1,
            'instructions' => 'Nội dung cần hoàn thiện giả lập',
            'created_by_user_id' => $staff->id,
        ], $overrides));
    }

    private function submissionData(ProjectDocument $document, User $student): array
    {
        return [
            'project_document_id' => $document->id,
            'submitted_by_user_id' => $student->id,
            'submitted_at' => now(),
        ];
    }
}
