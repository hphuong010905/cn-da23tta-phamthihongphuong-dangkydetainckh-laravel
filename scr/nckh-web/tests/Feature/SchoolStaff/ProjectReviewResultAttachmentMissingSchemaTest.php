<?php

namespace Tests\Feature\SchoolStaff;

use App\Enums\ProjectStatus;
use App\Enums\ReviewOutcome;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProjectReviewResultAttachmentMissingSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_attachment_routes_fail_cleanly_before_the_new_table_exists(): void
    {
        $student = $this->user(UserRole::Student, 1);
        $lecturer = $this->user(UserRole::Lecturer, 2);
        $staff = $this->user(UserRole::SchoolStaff, 3);
        $project = Project::create([
            'principal_student_id' => $student->id,
            'supervisor_lecturer_id' => $lecturer->id,
            'title' => 'Hồ sơ trước migration chứng cứ',
            'status' => ProjectStatus::Received,
            'submitted_at' => now(),
        ]);
        $result = $project->reviewResults()->create([
            'version_number' => 1,
            'reviewed_on' => now()->toDateString(),
            'outcome' => ReviewOutcome::Passed,
            'conclusion' => 'Kết luận thử nghiệm',
            'source_reference' => 'Nguồn nội bộ',
            'recorded_by_user_id' => $staff->id,
            'recorded_at' => now(),
        ]);

        // PHPUnit uses SQLite :memory:. No schema or data in MySQL is touched.
        Schema::dropIfExists('project_review_result_attachments');
        $this->assertFalse(Schema::hasTable('project_review_result_attachments'));
        $this->actingAs($staff);

        $this->get(route('school-staff.projects.review-results.attachments.download', [$project, $result, 999]))
            ->assertStatus(503);
        $this->delete(route('school-staff.projects.review-results.attachments.destroy', [$project, $result, 999]))
            ->assertStatus(503);
        $this->get(route('school-staff.projects.show', $project))->assertOk();
    }

    private function user(UserRole $role, int $number): User
    {
        return User::forceCreate([
            'name' => 'Người kiểm thử '.$number,
            'email' => 'missing-attachment-schema-'.$number.'@example.invalid',
            'password' => 'test-only-password',
            'role' => $role,
            'email_verified_at' => now(),
            'approved_at' => $role === UserRole::Lecturer ? now() : null,
        ]);
    }
}
