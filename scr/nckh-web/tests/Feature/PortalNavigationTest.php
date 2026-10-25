<?php

namespace Tests\Feature;

use App\Enums\UserRole;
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
