<?php

namespace Tests\Feature\SchoolStaff;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Be04cMissingSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_staff_and_student_project_pages_render_before_be04c_tables_exist(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student]);
        $lecturer = User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => now()]);
        $staff = User::factory()->create(['role' => UserRole::SchoolStaff]);
        $project = Project::create([
            'principal_student_id' => $student->id,
            'supervisor_lecturer_id' => $lecturer->id,
            'title' => 'Hồ sơ có trước BE-04C',
            'status' => ProjectStatus::Submitted,
            'submitted_at' => now(),
        ]);

        // This transaction runs on PHPUnit's in-memory SQLite database only.
        foreach ([
            'project_post_review_inspections',
            'project_post_review_submissions',
            'project_document_contents',
            'project_post_review_requests',
            'project_review_minute_results',
            'project_review_minutes',
        ] as $table) {
            Schema::dropIfExists($table);
            $this->assertFalse(Schema::hasTable($table));
        }

        $this->actingAs($staff)->get(route('school-staff.projects.show', $project))
            ->assertOk()
            ->assertSee($project->title)
            ->assertSee('Chức năng này chưa sẵn sàng trên cơ sở dữ liệu hiện tại.');
        $this->get(route('school-staff.review-minutes.create'))->assertStatus(503);

        $this->actingAs($student)->get(route('student.projects.show', $project))
            ->assertOk()
            ->assertSee($project->title)
            ->assertDontSee('Yêu cầu hoàn thiện thuyết minh sau hội đồng');
    }
}
