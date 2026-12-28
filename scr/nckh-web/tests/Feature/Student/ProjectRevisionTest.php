<?php

namespace Tests\Feature\Student;

use App\Actions\Projects\RequestProjectSupplementation;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectRevisionRequest;
use App\Models\ProjectStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class ProjectRevisionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_owner_sees_request_and_submits_private_version_two_without_overwriting_version_one(): void
    {
        [$project, $student, $staff, $oldDocument] = $this->fixture();
        $this->requestSupplementation($staff, $project, 'Cần bổ sung nội dung thuyết minh.');

        $this->actingAs($student)->get(route('student.projects.show', $project))
            ->assertOk()->assertSee('Cần bổ sung nội dung thuyết minh.')
            ->assertSee('Nộp hồ sơ bổ sung')->assertDontSee($oldDocument->stored_path);
        $this->post(route('student.projects.revisions.store', $project), $this->payload())
            ->assertRedirect(route('student.projects.show', $project))
            ->assertSessionHas('status', 'Đã nộp hồ sơ bổ sung.');

        $newDocument = $project->documents()->where('version_number', 2)->firstOrFail();
        $request = ProjectRevisionRequest::firstOrFail();
        $this->assertSame($student->id, $newDocument->uploaded_by_user_id);
        $this->assertSame('ban-bo-sung.pdf', $newDocument->original_name);
        $this->assertSame('application/pdf', $newDocument->mime_type);
        $this->assertGreaterThan(0, $newDocument->size_bytes);
        $this->assertSame($project->id, $newDocument->project_id);
        $this->assertSame($newDocument->id, $request->resolved_document_id);
        $this->assertSame($project->id, $request->resolvedDocument->project_id);
        $this->assertNotNull($request->resolved_at);
        $this->assertSame(ProjectStatus::Submitted, $project->fresh()->status);
        $this->assertDatabaseCount('project_documents', 2);
        $this->assertDatabaseHas('project_status_histories', [
            'project_id' => $project->id,
            'from_status' => ProjectStatus::SupplementationRequested->value,
            'to_status' => ProjectStatus::Submitted->value,
            'changed_by_user_id' => $student->id,
        ]);
        Storage::disk('local')->assertExists($oldDocument->stored_path);
        Storage::disk('local')->assertExists($newDocument->stored_path);
        $this->assertNotSame($oldDocument->stored_path, $newDocument->stored_path);
        $this->get(route('student.projects.documents.download', [$project, $oldDocument]))
            ->assertOk()->assertDownload($oldDocument->original_name);
        $this->get(route('student.projects.show', $project))
            ->assertOk()->assertSee('Các phiên bản trước')->assertDontSee('Nộp hồ sơ bổ sung</button>', false);
    }

    public function test_second_request_creates_version_three_and_resolves_its_own_request(): void
    {
        [$project, $student, $staff, $first] = $this->fixture();
        $this->requestSupplementation($staff, $project, 'Lần một');
        $this->actingAs($student)->post(route('student.projects.revisions.store', $project), $this->payload())
            ->assertRedirect();
        $second = $project->documents()->where('version_number', 2)->firstOrFail();

        $this->requestSupplementation($staff, $project, 'Lần hai');
        $this->post(route('student.projects.revisions.store', $project), $this->payload([
            'proposal_file' => UploadedFile::fake()->create(
                'ban-bo-sung.docx', 100,
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            ),
        ]))->assertRedirect();

        $third = $project->documents()->where('version_number', 3)->firstOrFail();
        $this->assertSame('application/vnd.openxmlformats-officedocument.wordprocessingml.document', $third->mime_type);
        $this->assertSame([1, 2, 3], $project->documents()->orderBy('version_number')->pluck('version_number')->all());
        $this->assertSame(0, $project->openRevisionRequest()->count());
        $this->assertSame(2, $project->revisionRequests()->whereNotNull('resolved_at')->count());
        Storage::disk('local')->assertExists($first->stored_path);
        Storage::disk('local')->assertExists($second->stored_path);
        Storage::disk('local')->assertExists($third->stored_path);
    }

    public function test_owner_cannot_submit_without_open_request_or_after_project_is_received(): void
    {
        [$project, $student, $staff] = $this->fixture();
        $this->actingAs($student)->get(route('student.projects.show', $project))
            ->assertOk()->assertDontSee('Nộp hồ sơ bổ sung</button>', false);
        $this->post(route('student.projects.revisions.store', $project), $this->payload())->assertStatus(409);

        $project->status = ProjectStatus::SupplementationRequested;
        $project->save();
        $this->post(route('student.projects.revisions.store', $project), $this->payload())->assertStatus(409);

        $project->status = ProjectStatus::Received;
        $project->save();
        $this->post(route('student.projects.revisions.store', $project), $this->payload())->assertStatus(409);
        $this->assertDatabaseCount('project_documents', 1);
        $this->assertDatabaseCount('project_revision_requests', 0);
    }

    public function test_other_students_and_roles_cannot_view_or_submit_revision(): void
    {
        [$project, $student, $staff] = $this->fixture();
        $this->requestSupplementation($staff, $project, 'Yêu cầu riêng');
        $other = $this->user(UserRole::Student);

        $this->actingAs($other)->get(route('student.projects.show', $project))->assertNotFound();
        $this->post(route('student.projects.revisions.store', $project), $this->payload())->assertForbidden();
        foreach ([$staff, $this->user(UserRole::Lecturer), $this->user(UserRole::Admin)] as $user) {
            $this->actingAs($user)->post(route('student.projects.revisions.store', $project), $this->payload())
                ->assertForbidden();
        }
        $this->actingAs($this->user(UserRole::Student, verified: false))
            ->post(route('student.projects.revisions.store', $project), $this->payload())
            ->assertRedirect(route('verification.notice'));
        auth()->logout();
        $this->post(route('student.projects.revisions.store', $project), $this->payload())
            ->assertRedirect(route('login'));
        $this->assertDatabaseCount('project_documents', 1);
    }

    public function test_revision_file_validation_and_core_field_protection(): void
    {
        [$project, $student, $staff] = $this->fixture();
        $this->requestSupplementation($staff, $project, 'Bổ sung tệp');
        $this->actingAs($student);

        $this->post(route('student.projects.revisions.store', $project), [])
            ->assertSessionHasErrors('proposal_file');
        $this->post(route('student.projects.revisions.store', $project), $this->payload([
            'proposal_file' => UploadedFile::fake()->create('bad.pdf', 1, 'text/plain'),
        ]))->assertSessionHasErrors('proposal_file');
        $this->post(route('student.projects.revisions.store', $project), $this->payload([
            'proposal_file' => UploadedFile::fake()->create('large.pdf', 10241, 'application/pdf'),
        ]))->assertSessionHasErrors('proposal_file');
        $this->post(route('student.projects.revisions.store', $project), $this->payload([
            'title' => 'Tên bị thay',
            'members' => [['name' => 'Thành viên mới']],
            'status' => ProjectStatus::Received->value,
            'version_number' => 99,
            'uploaded_by_user_id' => $staff->id,
        ]))->assertSessionHasErrors(['title', 'members', 'status', 'version_number', 'uploaded_by_user_id']);

        $this->assertSame('Đề tài kiểm thử', $project->fresh()->title);
        $this->assertSame(ProjectStatus::SupplementationRequested, $project->fresh()->status);
        $this->assertDatabaseCount('project_documents', 1);
        $this->assertSame(1, $project->revisionRequests()->whereNull('resolved_at')->count());
    }

    public function test_failed_document_insert_rolls_back_and_cleans_new_file(): void
    {
        [$project, $student, $staff, $oldDocument] = $this->fixture();
        $this->requestSupplementation($staff, $project, 'Bổ sung');
        ProjectDocument::creating(function (): void {
            throw new RuntimeException('Simulated document failure');
        });

        try {
            $this->withoutExceptionHandling()->actingAs($student)
                ->post(route('student.projects.revisions.store', $project), $this->payload());
            $this->fail('Expected a simulated document failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated document failure', $exception->getMessage());
        } finally {
            ProjectDocument::flushEventListeners();
        }

        $this->assertSame(ProjectStatus::SupplementationRequested, $project->fresh()->status);
        $this->assertDatabaseCount('project_documents', 1);
        $this->assertNull(ProjectRevisionRequest::firstOrFail()->resolved_at);
        $this->assertDatabaseCount('project_status_histories', 1);
        $this->assertSame([$oldDocument->stored_path], Storage::disk('local')->allFiles('projects'));
    }

    public function test_document_cannot_resolve_a_request_from_another_project(): void
    {
        [$project, $student, $staff, $oldDocument] = $this->fixture();
        $foreign = $this->fixture()[0];
        $this->requestSupplementation($staff, $project, 'Bổ sung');
        ProjectDocument::creating(function (ProjectDocument $document) use ($foreign): void {
            $document->project_id = $foreign->id;
        });

        try {
            $this->withoutExceptionHandling()->actingAs($student)
                ->post(route('student.projects.revisions.store', $project), $this->payload());
            $this->fail('Expected a document-project mismatch.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Tài liệu bổ sung không thuộc hồ sơ.', $exception->getMessage());
        } finally {
            ProjectDocument::flushEventListeners();
        }

        $this->assertNull(ProjectRevisionRequest::firstOrFail()->resolved_document_id);
        $this->assertSame(ProjectStatus::SupplementationRequested, $project->fresh()->status);
        $this->assertSame(2, ProjectDocument::count());
        Storage::disk('local')->assertExists($oldDocument->stored_path);
    }

    public function test_failed_history_insert_rolls_back_document_request_resolution_and_status(): void
    {
        [$project, $student, $staff, $oldDocument] = $this->fixture();
        $this->requestSupplementation($staff, $project, 'Bổ sung');
        ProjectStatusHistory::creating(function (): void {
            throw new RuntimeException('Simulated history failure');
        });

        try {
            $this->withoutExceptionHandling()->actingAs($student)
                ->post(route('student.projects.revisions.store', $project), $this->payload());
            $this->fail('Expected a simulated history failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated history failure', $exception->getMessage());
        } finally {
            ProjectStatusHistory::flushEventListeners();
        }

        $this->assertSame(ProjectStatus::SupplementationRequested, $project->fresh()->status);
        $this->assertDatabaseCount('project_documents', 1);
        $this->assertNull(ProjectRevisionRequest::firstOrFail()->resolved_at);
        $this->assertDatabaseCount('project_status_histories', 1);
        $this->assertSame([$oldDocument->stored_path], Storage::disk('local')->allFiles('projects'));
    }

    public function test_legacy_project_has_no_backfilled_history_but_new_submission_records_initial_history(): void
    {
        [$legacy, $student] = $this->fixture();
        $this->assertDatabaseCount('project_status_histories', 0);
        $this->actingAs($student)->get(route('student.projects.show', $legacy))->assertOk();

        $newStudent = $this->user(UserRole::Student);
        $lecturer = $this->user(UserRole::Lecturer);
        $this->actingAs($newStudent)->post(route('student.projects.store'), [
            'title' => 'Đề tài mới',
            'supervisor_lecturer_id' => $lecturer->id,
            'proposal_file' => UploadedFile::fake()->create('new.pdf', 100, 'application/pdf'),
            'product_classifications' => [['type' => 'software']],
        ])->assertRedirect();

        $new = Project::where('title', 'Đề tài mới')->firstOrFail();
        $this->assertDatabaseHas('project_status_histories', [
            'project_id' => $new->id,
            'from_status' => null,
            'to_status' => ProjectStatus::Submitted->value,
            'changed_by_user_id' => $newStudent->id,
        ]);
        $this->assertSame(0, $legacy->statusHistories()->count());
    }

    public function test_new_submission_history_failure_rolls_back_project_document_and_file(): void
    {
        $student = $this->user(UserRole::Student);
        $lecturer = $this->user(UserRole::Lecturer);
        ProjectStatusHistory::creating(function (): void {
            throw new RuntimeException('Simulated initial history failure');
        });

        try {
            $this->withoutExceptionHandling()->actingAs($student)->post(route('student.projects.store'), [
                'title' => 'Đề tài mới',
                'supervisor_lecturer_id' => $lecturer->id,
                'proposal_file' => UploadedFile::fake()->create('new.pdf', 100, 'application/pdf'),
                'product_classifications' => [['type' => 'software']],
            ]);
            $this->fail('Expected a simulated history failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated initial history failure', $exception->getMessage());
        } finally {
            ProjectStatusHistory::flushEventListeners();
        }

        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('project_documents', 0);
        $this->assertDatabaseCount('project_status_histories', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('projects'));
    }

    private function fixture(): array
    {
        $student = $this->user(UserRole::Student);
        $staff = $this->user(UserRole::SchoolStaff);
        $lecturer = $this->user(UserRole::Lecturer);
        $project = Project::create([
            'principal_student_id' => $student->id,
            'supervisor_lecturer_id' => $lecturer->id,
            'title' => 'Đề tài kiểm thử',
            'status' => ProjectStatus::Submitted,
            'submitted_at' => now(),
        ]);
        $path = 'projects/'.$project->id.'/documents/'.Str::uuid().'.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4');
        $document = $project->documents()->create([
            'uploaded_by_user_id' => $student->id,
            'original_name' => 'ban-dau.pdf',
            'stored_path' => $path,
            'mime_type' => 'application/pdf',
            'size_bytes' => 8,
            'version_number' => 1,
        ]);

        return [$project, $student, $staff, $document];
    }

    private function user(UserRole $role, bool $verified = true): User
    {
        $factory = $verified ? User::factory() : User::factory()->unverified();

        return $factory->create([
            'role' => $role,
            'approved_at' => $role === UserRole::Lecturer ? now() : null,
        ]);
    }

    private function requestSupplementation(User $staff, Project $project, string $note): void
    {
        app(RequestProjectSupplementation::class)->handle($staff, $project, $note);
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'proposal_file' => UploadedFile::fake()->create('ban-bo-sung.pdf', 100, 'application/pdf'),
        ], $overrides);
    }
}
