<?php

namespace Tests\Feature\Student;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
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

        $index = $this->actingAs($student)->get(route('student.projects.index'))
            ->assertOk()->assertSee($own->title)->assertDontSee($foreign->title);
        $this->assertStringContainsString('Chủ nhiệm', $this->cardFor($index, $own));
        $this->assertStringContainsString('href="'.route('student.projects.show', $own).'"', $this->cardFor($index, $own));
        $this->get(route('student.projects.show', $own))->assertOk()->assertSee($own->title);
        $this->get(route('student.projects.show', $foreign))->assertNotFound()
            ->assertDontSee($foreign->title);
    }

    public function test_index_combines_principal_and_linked_member_projects_in_one_card_list(): void
    {
        $student = $this->user(UserRole::Student);
        $other = $this->user(UserRole::Student);
        $lecturer = $this->user(UserRole::Lecturer, approved: true);
        $principalProject = $this->project($student, $lecturer, 'Đề tài chủ nhiệm');
        $memberProject = $this->project($other, $lecturer, 'Đề tài tham gia');
        $unrelated = $this->project($other, $lecturer, 'Đề tài không liên quan');
        $memberProject->members()->create([
            'user_id' => $student->id,
            'name' => $student->name,
            'email' => $student->email,
        ]);

        $response = $this->actingAs($student)->get(route('student.projects.index'))
            ->assertOk()
            ->assertSee('Hiển thị các đề tài bạn làm chủ nhiệm hoặc tham gia với vai trò thành viên.')
            ->assertDontSee($unrelated->title);

        $principalCard = $this->cardFor($response, $principalProject);
        $memberCard = $this->cardFor($response, $memberProject);
        $this->assertSame(2, substr_count($response->getContent(), '<article '));
        $this->assertStringContainsString('Chủ nhiệm', $principalCard);
        $this->assertStringContainsString('Thành viên', $memberCard);
        $this->assertStringContainsString('Giảng viên hướng dẫn:', $memberCard);
        $this->assertStringContainsString('href="'.route('student.projects.show', $principalProject).'"', $principalCard);
        $this->assertStringNotContainsString('href="'.route('student.projects.show', $memberProject).'"', $memberCard);
        $this->assertStringNotContainsString('Xem chi tiết', $memberCard);
    }

    public function test_member_only_sees_linked_project_but_cannot_open_detail_download_or_submit_revision(): void
    {
        Storage::fake('local');
        $student = $this->user(UserRole::Student);
        $principal = $this->user(UserRole::Student);
        $lecturer = $this->user(UserRole::Lecturer, approved: true);
        $linked = $this->project($principal, $lecturer, 'Đề tài có liên kết tài khoản');
        $linked->members()->create([
            'user_id' => $student->id,
            'name' => $student->name,
            'email' => $student->email,
        ]);
        $document = $this->document($linked, $principal);

        $response = $this->actingAs($student)->get(route('student.projects.index'))->assertOk();
        $this->assertStringContainsString('Thành viên', $this->cardFor($response, $linked));
        $this->assertStringNotContainsString('Xem chi tiết', $this->cardFor($response, $linked));
        $response->assertSee('href="'.route('student.projects.create').'"', false)
            ->assertDontSee($document->stored_path);

        $this->get(route('student.projects.show', $linked))->assertNotFound();
        $this->get(route('student.projects.documents.download', [$linked, $document]))->assertNotFound();
        $this->post(route('student.projects.revisions.store', $linked))->assertForbidden();
        $this->get(route('student.projects.create'))->assertOk();
    }

    public function test_unlinked_member_email_or_name_match_does_not_grant_list_access(): void
    {
        $student = $this->user(UserRole::Student);
        $principal = $this->user(UserRole::Student);
        $lecturer = $this->user(UserRole::Lecturer, approved: true);
        $project = $this->project($principal, $lecturer, 'Đề tài chưa liên kết tài khoản');
        $project->members()->create([
            'user_id' => null,
            'name' => $student->name,
            'email' => $student->email,
        ]);

        $this->actingAs($student)->get(route('student.projects.index'))
            ->assertOk()
            ->assertDontSee($project->title)
            ->assertSee('Bạn chưa có đề tài nào trong danh sách.');
        $this->get(route('student.projects.show', $project))->assertNotFound();
    }

    public function test_principal_and_member_of_same_project_gets_one_principal_card(): void
    {
        $student = $this->user(UserRole::Student);
        $lecturer = $this->user(UserRole::Lecturer, approved: true);
        $project = $this->project($student, $lecturer, 'Đề tài trùng vai trò');
        $project->members()->create([
            'user_id' => $student->id,
            'name' => $student->name,
            'email' => $student->email,
        ]);

        $response = $this->actingAs($student)->get(route('student.projects.index'))->assertOk();
        $this->assertSame(1, substr_count($response->getContent(), '<article '));
        $card = $this->cardFor($response, $project);
        $this->assertStringContainsString('Chủ nhiệm', $card);
        $this->assertStringNotContainsString('Thành viên', $card);
        $this->assertStringContainsString('href="'.route('student.projects.show', $project).'"', $card);
    }

    public function test_combined_list_paginates_in_submitted_date_and_id_order_without_duplicates(): void
    {
        $student = $this->user(UserRole::Student);
        $lecturer = $this->user(UserRole::Lecturer, approved: true);
        $submittedAt = now()->startOfMinute();
        $projects = [];

        for ($index = 0; $index < 12; $index++) {
            $principal = $index === 0 ? $student : $this->user(UserRole::Student);
            $project = $this->project($principal, $lecturer, 'Đề tài phân trang '.$index);
            $project->update(['submitted_at' => $submittedAt]);

            if ($index !== 0) {
                $project->members()->create([
                    'user_id' => $student->id,
                    'name' => $student->name,
                    'email' => $student->email,
                ]);
            }

            $projects[] = $project;
        }

        $this->actingAs($student);
        $first = $this->get(route('student.projects.index'))->assertOk();
        $second = $this->get(route('student.projects.index', ['page' => 2]))->assertOk();

        preg_match_all('/Hồ sơ #(\d+)/u', $first->getContent(), $firstIds);
        preg_match_all('/Hồ sơ #(\d+)/u', $second->getContent(), $secondIds);
        $expected = array_map(fn (Project $project): string => (string) $project->id, array_reverse($projects));
        $this->assertSame(array_slice($expected, 0, 10), $firstIds[1]);
        $this->assertSame(array_slice($expected, 10), $secondIds[1]);
        $this->assertSame(12, count(array_unique([...$firstIds[1], ...$secondIds[1]])));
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

    private function cardFor(TestResponse $response, Project $project): string
    {
        preg_match_all('/<article\b[^>]*>.*?<\/article>/s', $response->getContent(), $matches);

        foreach ($matches[0] as $card) {
            if (str_contains($card, 'Hồ sơ #'.$project->id.'<')) {
                return $card;
            }
        }

        $this->fail('Không tìm thấy thẻ HTML của đề tài #'.$project->id.'.');
    }
}
