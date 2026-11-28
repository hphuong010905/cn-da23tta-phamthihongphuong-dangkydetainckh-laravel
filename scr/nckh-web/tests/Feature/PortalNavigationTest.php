<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PortalNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_menu_uses_real_routes_and_marks_the_current_item(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student]);
        $this->actingAs($student);

        $response = $this->get(route('app.student'))
            ->assertOk()
            ->assertSee('Điều hướng nghiệp vụ')
            ->assertSee('href="'.route('student.projects.index').'"', false)
            ->assertSee('href="'.route('student.projects.create').'"', false)
            ->assertSee('method="POST" action="'.route('logout').'"', false)
            ->assertSee('name="_token"', false);
        $this->assertActiveLink($response, route('app.student'));

        $response = $this->get(route('student.projects.index'))->assertOk();
        $this->assertActiveLink($response, route('student.projects.index'));

        $response = $this->get(route('student.projects.create'))->assertOk();
        $this->assertActiveLink($response, route('student.projects.create'));
    }

    public function test_student_with_each_unfinished_status_keeps_project_navigation_but_cannot_see_registration_link(): void
    {
        $lecturer = User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => now()]);

        foreach ([ProjectStatus::Submitted, ProjectStatus::SupplementationRequested, ProjectStatus::Received] as $status) {
            $student = User::factory()->create(['role' => UserRole::Student]);
            Project::create([
                'principal_student_id' => $student->id,
                'supervisor_lecturer_id' => $lecturer->id,
                'title' => 'Đề tài đang diễn ra',
                'status' => $status,
                'submitted_at' => now(),
            ]);

            $this->actingAs($student)->get(route('app.student'))
                ->assertOk()
                ->assertSee('Hồ sơ của tôi')
                ->assertDontSee('href="'.route('student.projects.create').'"', false);
            $this->get(route('student.projects.index'))
                ->assertOk()
                ->assertSee('Hồ sơ của tôi')
                ->assertDontSee('href="'.route('student.projects.create').'"', false);
            $this->get(route('student.projects.create'))
                ->assertRedirect(route('student.projects.index'));
        }
    }

    public function test_student_who_is_only_a_member_can_still_see_registration_navigation(): void
    {
        $member = User::factory()->create(['role' => UserRole::Student]);
        $principal = User::factory()->create(['role' => UserRole::Student]);
        $lecturer = User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => now()]);
        $project = Project::create([
            'principal_student_id' => $principal->id,
            'supervisor_lecturer_id' => $lecturer->id,
            'title' => 'Đề tài của sinh viên khác',
            'status' => ProjectStatus::Submitted,
            'submitted_at' => now(),
        ]);
        $project->members()->create(['user_id' => $member->id, 'name' => $member->name, 'email' => $member->email]);

        $response = $this->actingAs($member)->get(route('app.student'))->assertOk();
        $this->assertSame(2, substr_count($response->getContent(), 'href="'.route('student.projects.create').'"'));
        $this->get(route('student.projects.index'))
            ->assertOk()
            ->assertSee('href="'.route('student.projects.create').'"', false);
        $this->get(route('student.projects.create'))->assertOk();
    }

    public function test_other_roles_only_see_their_existing_portal_destinations(): void
    {
        $lecturer = User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => now()]);
        $response = $this->actingAs($lecturer)->get(route('app.lecturer'))
            ->assertOk()
            ->assertDontSee('href="'.route('student.projects.create').'"', false);
        $this->assertActiveLink($response, route('app.lecturer'));

        auth()->logout();
        $staff = User::factory()->create(['role' => UserRole::SchoolStaff]);
        $response = $this->actingAs($staff)->get(route('app.school-staff'))
            ->assertOk()
            ->assertDontSee('href="'.route('student.projects.create').'"', false);
        $this->assertActiveLink($response, route('app.school-staff'));

        auth()->logout();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $response = $this->actingAs($admin)->get(route('admin.lecturers.pending'))
            ->assertOk()
            ->assertSee('href="'.route('app.admin').'"', false)
            ->assertDontSee('href="'.route('student.projects.create').'"', false);
        $this->assertActiveLink($response, route('admin.lecturers.pending'));
    }

    public function test_restricted_accounts_do_not_get_business_navigation(): void
    {
        $student = User::factory()->unverified()->create(['role' => UserRole::Student]);
        $this->actingAs($student)->get(route('verification.notice'))
            ->assertOk()
            ->assertDontSee('Điều hướng nghiệp vụ');

        auth()->logout();
        $lecturer = User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => null]);
        $this->actingAs($lecturer)->get(route('account.approval-pending'))
            ->assertOk()
            ->assertDontSee('Điều hướng nghiệp vụ');
    }

    private function assertActiveLink(TestResponse $response, string $url): void
    {
        $this->assertMatchesRegularExpression(
            '~<a href="'.preg_quote($url, '~').'"\s+aria-current="page"~',
            $response->getContent()
        );
    }
}
