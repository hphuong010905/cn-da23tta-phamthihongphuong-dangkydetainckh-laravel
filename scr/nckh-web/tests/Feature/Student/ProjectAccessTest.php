<?php

namespace Tests\Feature\Student;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_and_show_only_expose_the_principals_projects(): void
    {
        $student = $this->user(UserRole::Student);
        $other = $this->user(UserRole::Student);
        $lecturer = $this->user(UserRole::Lecturer, approved: true);
        $own = $this->project($student, $lecturer, 'Đề tài của tôi');
        $foreign = $this->project($other, $lecturer, 'Đề tài người khác');

        $this->actingAs($student)->get(route('student.projects.index'))
            ->assertOk()->assertSee($own->title)->assertDontSee($foreign->title);
        $this->get(route('student.projects.show', $own))->assertOk()->assertSee($own->title);
        $this->get(route('student.projects.show', $foreign))->assertNotFound()
            ->assertDontSee($foreign->title);
    }

    public function test_download_requires_ownership_and_matching_document(): void
    {
        Storage::fake('local');
        $student = $this->user(UserRole::Student);
        $other = $this->user(UserRole::Student);
        $lecturer = $this->user(UserRole::Lecturer, approved: true);
        $own = $this->project($student, $lecturer, 'Đề tài của tôi');
        $foreign = $this->project($other, $lecturer, 'Đề tài người khác');
        $ownDocument = $this->document($own, $student);
        $foreignDocument = $this->document($foreign, $other);

        $this->actingAs($student)->get(route('student.projects.show', $own))
            ->assertOk()->assertSee($ownDocument->original_name)
            ->assertDontSee($ownDocument->stored_path);

        $this->get(route('student.projects.documents.download', [$own, $ownDocument]))
            ->assertOk()->assertDownload($ownDocument->original_name);
        $this->get(route('student.projects.documents.download', [$foreign, $foreignDocument]))
            ->assertNotFound();
        $this->get(route('student.projects.documents.download', [$own, $foreignDocument]))
            ->assertNotFound();
    }

    public function test_create_page_only_lists_eligible_lecturers(): void
    {
        $student = $this->user(UserRole::Student);
        $approved = $this->user(UserRole::Lecturer, approved: true);
        $unverified = $this->user(UserRole::Lecturer, approved: true, verified: false);
        $unapproved = $this->user(UserRole::Lecturer);

        $this->actingAs($student)->get(route('student.projects.create'))
            ->assertOk()->assertSee($approved->email)
            ->assertDontSee($unverified->email)
            ->assertDontSee($unapproved->email);
    }

    public function test_guest_unverified_user_and_other_roles_cannot_access_student_projects(): void
    {
        $this->get(route('student.projects.index'))->assertRedirect(route('login'));
        $this->post(route('student.projects.store'))->assertRedirect(route('login'));

        $unverified = $this->user(UserRole::Student, verified: false);
        $this->actingAs($unverified)->get(route('student.projects.index'))
            ->assertRedirect(route('verification.notice'));
        $this->post(route('student.projects.store'))
            ->assertRedirect(route('verification.notice'));

        foreach ([UserRole::Lecturer, UserRole::SchoolStaff, UserRole::Admin] as $role) {
            $user = $this->user($role, approved: $role === UserRole::Lecturer);
            $this->actingAs($user)->get(route('student.projects.index'))->assertForbidden();
            $this->post(route('student.projects.store'))->assertForbidden();
        }
    }

    public function test_prototype_pages_still_render(): void
    {
        foreach (['login', 'dashboard', 'projects', 'projects.create', 'schedule', 'documents'] as $page) {
            $this->get(route('prototype.'.$page))->assertOk();
        }
    }

    private function user(UserRole $role, bool $approved = false, bool $verified = true): User
    {
        $factory = User::factory();
        if (! $verified) {
            $factory = $factory->unverified();
        }

        return $factory->create([
            'role' => $role,
            'approved_at' => $approved ? now() : null,
        ]);
    }

    private function project(User $student, User $lecturer, string $title): Project
    {
        return Project::create([
            'principal_student_id' => $student->id,
            'supervisor_lecturer_id' => $lecturer->id,
            'title' => $title,
            'status' => ProjectStatus::Submitted,
            'submitted_at' => now(),
        ]);
    }

    private function document(Project $project, User $student): ProjectDocument
    {
        $path = 'projects/'.$project->id.'/documents/test.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4');

        return $project->documents()->create([
            'uploaded_by_user_id' => $student->id,
            'original_name' => 'thuyet-minh.pdf',
            'stored_path' => $path,
            'mime_type' => 'application/pdf',
            'size_bytes' => 8,
            'version_number' => 1,
        ]);
    }
}
