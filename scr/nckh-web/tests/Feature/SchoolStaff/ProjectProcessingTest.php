<?php

namespace Tests\Feature\SchoolStaff;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectRevisionRequest;
use App\Models\ProjectStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class ProjectProcessingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_staff_can_search_filter_paginate_and_open_projects(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $student = $this->user(UserRole::Student);
        $student->name = 'Nguyễn An';
        $student->email = 'nguyenthuan@st.tvu.edu.vn';
        $student->save();
        $titleMatch = $this->project('Nghiên cứu cây xanh');
        $studentMatch = $this->project('Đề tài cảm biến', $student);
        $received = $this->project('Hồ sơ đã tiếp nhận');
        $received->update(['status' => ProjectStatus::Received]);

        $this->actingAs($staff)->get(route('school-staff.projects.index'))
            ->assertOk()->assertSee($titleMatch->title)->assertSee($studentMatch->title)
            ->assertSee($received->title)->assertSee('Hồ sơ đề tài NCKH');
        $this->get(route('school-staff.projects.index', ['q' => 'cây xanh']))
            ->assertOk()->assertSee($titleMatch->title)->assertDontSee($studentMatch->title);
        $this->get(route('school-staff.projects.index', ['q' => 'Nguyễn An']))
            ->assertOk()->assertSee($studentMatch->title)->assertDontSee($titleMatch->title);
        $this->get(route('school-staff.projects.index', ['q' => 'nguyenthuan@st.tvu.edu.vn']))
            ->assertOk()->assertSee($studentMatch->title)->assertDontSee($titleMatch->title);
        $this->get(route('school-staff.projects.index', ['status' => ProjectStatus::Received->value]))
            ->assertOk()->assertSee($received->title)->assertDontSee($titleMatch->title);

        $this->get(route('school-staff.projects.show', $titleMatch))
            ->assertOk()->assertSee($titleMatch->title)->assertSee('Tiếp nhận hồ sơ')
            ->assertSee('Yêu cầu bổ sung');
        $this->get(route('school-staff.projects.show', $received))
            ->assertOk()->assertDontSee('Tiếp nhận hồ sơ</button>', false)
            ->assertDontSee('Yêu cầu bổ sung</button>', false);

        for ($index = 0; $index < 16; $index++) {
            $this->project('Hồ sơ phân trang '.$index);
        }
        $this->get(route('school-staff.projects.index', ['status' => ProjectStatus::Submitted->value]))
            ->assertOk()->assertSee('page=2', false)->assertSee('status=submitted', false);
        $this->get(route('school-staff.projects.index', ['q' => 'Hồ sơ phân trang']))
            ->assertOk()->assertSee('page=2', false)->assertSee('q='.rawurlencode('Hồ sơ phân trang'), false);
    }

    public function test_staff_download_uses_private_document_and_checks_project_membership(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project('Hồ sơ đúng');
        $other = $this->project('Hồ sơ khác');
        $document = $this->document($project);
        $foreign = $this->document($other);

        $this->actingAs($staff)->get(route('school-staff.projects.show', $project))
            ->assertOk()->assertSee($document->original_name)
            ->assertDontSee($document->stored_path);
        $this->get(route('school-staff.projects.documents.download', [$project, $document]))
            ->assertOk()->assertDownload($document->original_name);
        $this->get(route('school-staff.projects.documents.download', [$project, $foreign]))
            ->assertNotFound();
        $this->assertSame(storage_path('app/private'), config('filesystems.disks.local.root'));
    }

    public function test_staff_receives_submitted_project_once_and_records_history(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project();
        $this->assertDatabaseCount('project_status_histories', 0);

        $this->actingAs($staff)->post(route('school-staff.projects.receive', $project))
            ->assertRedirect(route('school-staff.projects.show', $project))
            ->assertSessionHas('status', 'Đã tiếp nhận hồ sơ đề tài.');
        $this->assertSame(ProjectStatus::Received, $project->fresh()->status);
        $this->assertDatabaseHas('project_status_histories', [
            'project_id' => $project->id,
            'from_status' => ProjectStatus::Submitted->value,
            'to_status' => ProjectStatus::Received->value,
            'changed_by_user_id' => $staff->id,
        ]);
        $this->post(route('school-staff.projects.receive', $project))->assertStatus(409);
        $this->post(route('school-staff.projects.supplementation-requests.store', $project), ['note' => 'Bổ sung'])
            ->assertStatus(409);
        $this->assertDatabaseCount('project_status_histories', 1);
        $this->assertDatabaseCount('project_revision_requests', 0);
    }

    public function test_staff_request_supplementation_is_trimmed_and_cannot_be_opened_twice(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project();
        $original = $this->document($project);

        $this->actingAs($staff)->post(route('school-staff.projects.supplementation-requests.store', $project), [
            'note' => '  Vui lòng bổ sung thuyết minh.  ',
        ])->assertRedirect(route('school-staff.projects.show', $project))
            ->assertSessionHas('status', 'Đã gửi yêu cầu bổ sung hồ sơ.');

        $request = ProjectRevisionRequest::firstOrFail();
        $this->assertSame('Vui lòng bổ sung thuyết minh.', $request->note);
        $this->assertSame($staff->id, $request->requested_by_user_id);
        $this->assertNull($request->resolved_at);
        $this->assertSame(ProjectStatus::SupplementationRequested, $project->fresh()->status);
        $this->assertDatabaseHas('project_status_histories', [
            'from_status' => ProjectStatus::Submitted->value,
            'to_status' => ProjectStatus::SupplementationRequested->value,
            'changed_by_user_id' => $staff->id,
        ]);
        Storage::disk('local')->assertExists($original->stored_path);

        $this->post(route('school-staff.projects.supplementation-requests.store', $project), ['note' => 'Yêu cầu nữa'])
            ->assertStatus(409);
        $this->post(route('school-staff.projects.receive', $project))->assertStatus(409);
        $this->assertDatabaseCount('project_revision_requests', 1);
        $this->assertDatabaseCount('project_status_histories', 1);
        $this->get(route('school-staff.projects.show', $project))
            ->assertOk()->assertSee('Đang chờ sinh viên bổ sung')
            ->assertDontSee('Yêu cầu bổ sung</button>', false);
    }

    public function test_note_is_required_non_whitespace_and_limited_to_five_thousand_characters(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project();
        $this->actingAs($staff)->post(route('school-staff.projects.supplementation-requests.store', $project), [])
            ->assertSessionHasErrors('note');
        $this->post(route('school-staff.projects.supplementation-requests.store', $project), ['note' => '   '])
            ->assertSessionHasErrors('note');
        $this->post(route('school-staff.projects.supplementation-requests.store', $project), ['note' => str_repeat('a', 5001)])
            ->assertSessionHasErrors('note');
        $this->assertDatabaseCount('project_revision_requests', 0);
        $this->assertSame(ProjectStatus::Submitted, $project->fresh()->status);
    }

    public function test_transaction_failure_rolls_back_status_request_and_history(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project();
        ProjectStatusHistory::creating(function (): void {
            throw new RuntimeException('Simulated history failure');
        });

        try {
            $this->withoutExceptionHandling()->actingAs($staff)
                ->post(route('school-staff.projects.supplementation-requests.store', $project), ['note' => 'Bổ sung']);
            $this->fail('Expected a simulated history failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated history failure', $exception->getMessage());
        } finally {
            ProjectStatusHistory::flushEventListeners();
        }

        $this->assertSame(ProjectStatus::Submitted, $project->fresh()->status);
        $this->assertDatabaseCount('project_revision_requests', 0);
        $this->assertDatabaseCount('project_status_histories', 0);
    }

    public function test_other_roles_guests_and_unverified_staff_cannot_use_staff_routes(): void
    {
        $project = $this->project();
        $document = $this->document($project);
        $routes = [
            ['get', route('school-staff.projects.index')],
            ['get', route('school-staff.projects.show', $project)],
            ['get', route('school-staff.projects.documents.download', [$project, $document])],
            ['post', route('school-staff.projects.receive', $project)],
            ['post', route('school-staff.projects.supplementation-requests.store', $project)],
        ];

        foreach ($routes as [$method, $url]) {
            $this->$method($url)->assertRedirect(route('login'));
        }
        foreach ([UserRole::Student, UserRole::Lecturer, UserRole::Admin] as $role) {
            $this->actingAs($this->user($role));
            foreach ($routes as [$method, $url]) {
                $this->$method($url)->assertForbidden();
            }
        }
        $this->actingAs($this->user(UserRole::SchoolStaff, verified: false));
        foreach ($routes as [$method, $url]) {
            $this->$method($url)->assertRedirect(route('verification.notice'));
        }
        $this->assertSame(ProjectStatus::Submitted, $project->fresh()->status);
    }

    private function user(UserRole $role, bool $verified = true): User
    {
        $factory = $verified ? User::factory() : User::factory()->unverified();

        return $factory->create([
            'role' => $role,
            'approved_at' => $role === UserRole::Lecturer ? now() : null,
        ]);
    }

    private function project(string $title = 'Đề tài kiểm thử', ?User $student = null): Project
    {
        $student ??= $this->user(UserRole::Student);
        $lecturer = $this->user(UserRole::Lecturer);

        return Project::create([
            'principal_student_id' => $student->id,
            'supervisor_lecturer_id' => $lecturer->id,
            'title' => $title,
            'status' => ProjectStatus::Submitted,
            'submitted_at' => now(),
        ]);
    }

    private function document(Project $project): ProjectDocument
    {
        $path = 'projects/'.$project->id.'/documents/'.Str::uuid().'.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4');

        return $project->documents()->create([
            'uploaded_by_user_id' => $project->principal_student_id,
            'original_name' => 'thuyet-minh.pdf',
            'stored_path' => $path,
            'mime_type' => 'application/pdf',
            'size_bytes' => 8,
            'version_number' => 1,
        ]);
    }
}
