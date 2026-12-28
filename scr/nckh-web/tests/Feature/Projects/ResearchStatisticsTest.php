<?php

namespace Tests\Feature\Projects;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use App\Services\Projects\ResearchStatistics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use ZipArchive;

class ResearchStatisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_selection_rejects_invalid_values_and_preserves_each_version(): void
    {
        Storage::fake('local');
        $student = $this->user(UserRole::Student);
        $lecturer = $this->user(UserRole::Lecturer);
        $staff = $this->user(UserRole::SchoolStaff);
        $payload = fn () => ['title' => 'Mô hình kiểm thử',
            'supervisor_lecturer_id' => $lecturer->id,
            'proposal_file' => UploadedFile::fake()->create('proposal.pdf', 1, 'application/pdf')];

        $this->actingAs($student)->post(route('student.projects.store'), $payload())
            ->assertSessionHasErrors('product_classifications');
        $this->post(route('student.projects.store'), $payload() + ['product_classifications' => [
            ['type' => 'unknown'], ['type' => 'software', 'quantity' => 0], ['type' => 'software'],
        ]])->assertSessionHasErrors(['product_classifications.0.type', 'product_classifications.1.quantity', 'product_classifications.2.type']);

        $this->post(route('student.projects.store'), $payload() + [
            'product_form' => '1', 'product_types' => ['software', 'domestic_article'], 'product_quantities' => ['software' => '2'],
        ])->assertSessionHasNoErrors();
        $project = Project::sole();
        $this->assertSame([['type' => 'software', 'quantity' => 2], ['type' => 'domestic_article', 'quantity' => null]],
            $project->documents()->sole()->product_classifications);
        $this->get(route('student.projects.show', $project))->assertOk()->assertSee('Chương trình máy tính');

        $this->actingAs($staff)->post(route('school-staff.projects.supplementation-requests.store', $project),
            ['note' => 'Bổ sung mô tả để đối chiếu.'])->assertSessionHasNoErrors();
        $this->actingAs($student)->post(route('student.projects.revisions.store', $project),
            ['proposal_file' => UploadedFile::fake()->create('new.pdf', 1, 'application/pdf'),
                'product_classifications' => [['type' => 'prototype']]])->assertSessionHasNoErrors();

        $versions = $project->documents()->orderBy('version_number')->get();
        $this->assertCount(2, $versions);
        $this->assertSame('software', $versions[0]->product_classifications[0]['type']);
        $this->assertSame('prototype', $versions[1]->product_classifications[0]['type']);
    }

    public function test_assignment_basis_wins_over_newer_documents_and_products_do_not_duplicate_projects(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $supervisor = $this->user(UserRole::Lecturer);
        $project = $this->project(supervisor: $supervisor);
        $older = $this->document($project, 1, [['type' => 'software', 'quantity' => 2], ['type' => 'prototype', 'quantity' => null]]);
        $this->document($project, 2, [['type' => 'domestic_article', 'quantity' => 8]]);
        $decision = \App\Models\ProjectDecision::create([
            'decision_type' => \App\Models\ProjectDecision::ASSIGNMENT, 'decision_number' => 'QD-QA',
            'subject' => 'Quyết định kiểm thử', 'issuing_authority' => 'Đơn vị giả lập', 'issued_on' => today()->toDateString(),
            'recorded_by_user_id' => $staff->id, 'recorded_at' => now(), 'original_name' => 'qa.pdf',
            'stored_path' => 'qa/assignment.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 100,
        ]);
        $decision->links()->create(['project_id' => $project->id, 'approved_document_id' => $older->id,
            'published_at' => now(), 'published_by_user_id' => $staff->id]);
        $legacy = $this->project(supervisor: $supervisor);
        $this->document($legacy, 1, null);
        $this->project();

        $statistics = app(ResearchStatistics::class);
        $rows = $statistics->projects($supervisor, ['year' => now()->year]);
        $counts = $statistics->products($rows);
        $this->assertCount(2, $rows);
        $this->assertSame(1, $counts['unclassified']);
        $this->assertSame(1, $counts['groups']['Sản phẩm ứng dụng']);
        $this->assertSame(2, $counts['types']['software']['quantity']);
        $this->assertSame(1, $counts['types']['prototype']['count']);
        $this->assertSame(0, $counts['types']['domestic_article']['count']);
        $this->actingAs($staff)->get(route('school-staff.projects.index', ['product' => 'software']))
            ->assertOk()->assertSee($project->title)->assertDontSee($legacy->title);
        $this->actingAs($supervisor)->get(route('execution.supervised', ['product' => 'unclassified']))
            ->assertOk()->assertSee($legacy->title)->assertDontSee($project->title);
    }

    public function test_role_scopes_filtering_and_workbooks_use_all_matching_rows_and_text_cells(): void
    {
        $student = $this->user(UserRole::Student);
        $staff = $this->user(UserRole::SchoolStaff);
        $admin = $this->user(UserRole::Admin);
        $supervisor = $this->user(UserRole::Lecturer);
        $other = $this->project(title: 'Hồ sơ ngoài quyền');
        $first = $this->project($student, $supervisor, '=SUM(20+1) Tiếng Việt');
        $first->members()->create(['user_id' => $student->id, 'name' => $student->name, 'email' => $student->email]);
        for ($i = 1; $i <= 16; $i++) {
            $this->project(supervisor: $supervisor, title: 'Đề tài kiểm thử '.$i);
        }

        $this->actingAs($student)->get(route('app.student'))
            ->assertOk()->assertViewHas('overview', fn ($overview) => $overview['metrics']['Tổng đề tài tham gia'] === 1);
        $this->get(route('staff.statistics.index'))->assertForbidden();
        $this->get(route('lecturer.statistics.export'))->assertForbidden();
        $this->actingAs($admin)->get(route('staff.statistics.export', 'review'))->assertForbidden();
        $this->actingAs($supervisor)->get(route('admin.accounts.export'))->assertForbidden();
        $this->get(route('lecturer.statistics.index', ['year' => now()->year, 'to' => now()->toDateString()]))
            ->assertOk()->assertViewHas('rows', fn ($pager) => $pager->total() === 17 && $pager->count() === 15)
            ->assertDontSee($other->title);
        $xml = $this->worksheet($this->get(route('lecturer.statistics.export', ['page' => 2])));
        $this->assertStringContainsString('=SUM(20+1) Tiếng Việt', $xml);
        $this->assertStringContainsString('Đề tài kiểm thử 16', $xml);
        $this->assertStringNotContainsString($other->title, $xml);
        $this->assertStringNotContainsString('<f>', $xml);
        $this->assertStringContainsString('t="inlineStr"', $xml);

        foreach (['registration', 'review', 'progress', 'acceptance', 'products'] as $report) {
            $xml = $this->worksheet($this->actingAs($staff)->get(route('staff.statistics.export', $report)));
            $this->assertStringContainsString($other->title, $xml);
        }

        $this->actingAs($admin)->get(route('admin.accounts.index', ['role' => 'lecturer', 'verification' => 'verified', 'approval' => 'approved']))
            ->assertOk()->assertViewHas('metrics', fn ($metrics) => $metrics['Tổng tài khoản'] === 2);
        $xml = $this->worksheet($this->get(route('admin.accounts.export', ['role' => 'lecturer', 'q' => $supervisor->email])));
        $this->assertStringContainsString($supervisor->email, $xml);
        $this->assertStringNotContainsString($student->email, $xml);
        $this->assertStringNotContainsString($supervisor->password, $xml);
        $this->assertStringNotContainsString('remember_token', $xml);
    }

    public function test_pending_results_progress_deadlines_and_completed_stage_keep_separate_counts(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $pending = $this->project();
        $passed = $this->project();
        $failed = $this->project();
        $pending->forceFill(['lifecycle_stage' => 'in_progress'])->save();
        $passed->forceFill(['lifecycle_stage' => 'awaiting_finalization'])->save();
        $failed->forceFill(['lifecycle_stage' => 'closed_unsuccessful'])->save();
        $complete = $this->project();
        $complete->forceFill(['lifecycle_stage' => 'completed'])->save();
        foreach ([[$pending, 'passed', false], [$passed, 'passed', true], [$failed, 'failed', true]] as [$project, $result, $public]) {
            $review = $project->reviewResults()->create(['version_number' => 1, 'reviewed_on' => today(),
                'outcome' => $result, 'conclusion' => $public ? 'Kết luận công bố' : 'KẾT LUẬN NỘI BỘ QA',
                'source_reference' => 'Thử nghiệm', 'recorded_by_user_id' => $staff->id, 'recorded_at' => now()]);
            if ($public) {
                $review->publication()->create(['published_at' => now(), 'published_by_user_id' => $staff->id]);
            }
        }
        foreach ([[false, false], [true, true], [true, false]] as $i => [$published, $cancelled]) {
            $pending->progressPeriods()->create(['period_number' => $i + 1, 'period_name' => 'Kỳ thử '.($i + 1),
                'period_start_on' => today()->startOfMonth(), 'period_end_on' => today()->endOfMonth(),
                'due_at' => now()->subDay(), 'created_by_user_id' => $staff->id,
                'published_at' => $published ? now()->subDays(3) : null, 'cancelled_at' => $cancelled ? now()->subDay() : null]);
        }
        $statistics = app(ResearchStatistics::class);
        $rows = $statistics->projects($staff, []);
        $overview = $statistics->metrics($rows, 'overview');
        $this->assertSame(2, $overview['Chưa có kết quả công bố']);
        $this->assertSame(1, $overview['Xét duyệt Đạt']);
        $this->assertSame(1, $overview['Xét duyệt Không đạt']);
        $progress = $statistics->metrics($rows, 'progress');
        $this->assertSame(2, $progress['Kỳ đã công bố']);
        $this->assertSame(1, $progress['Kỳ đã công bố sau đó bị hủy']);
        $this->assertSame(1, $progress['Đề tài có kỳ quá hạn chưa nộp']);
        $acceptance = $statistics->metrics($rows, 'acceptance');
        $this->assertSame(1, $acceptance['Chờ hoàn thiện']);
        $this->assertSame(1, $acceptance['Đã hoàn thành']);
        $xml = $this->worksheet($this->actingAs($staff)->get(route('staff.statistics.export', 'review')));
        $this->assertStringNotContainsString('KẾT LUẬN NỘI BỘ QA', $xml);
        $this->assertStringContainsString('Kết luận công bố', $xml);
    }

    private function worksheet(TestResponse $response): string
    {
        $response->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $path = tempnam(sys_get_temp_dir(), 'qa-xlsx-');
        file_put_contents($path, $response->streamedContent());
        $zip = new ZipArchive;
        try {
            $this->assertTrue($zip->open($path));
            $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
            $this->assertNotFalse(simplexml_load_string($sheet));

            return $sheet;
        } finally {
            $zip->close();
            unlink($path);
        }
    }

    private function user(UserRole $role): User
    {
        return User::factory()->create(['role' => $role, 'email_verified_at' => now(),
            'is_active' => true, 'approved_at' => $role === UserRole::Lecturer ? now() : null]);
    }

    private function project(?User $student = null, ?User $supervisor = null, ?string $title = null): Project
    {
        return Project::create(['title' => $title ?? 'Hồ sơ QA '.fake()->unique()->uuid(),
            'principal_student_id' => ($student ?? $this->user(UserRole::Student))->id,
            'supervisor_lecturer_id' => ($supervisor ?? $this->user(UserRole::Lecturer))->id,
            'status' => ProjectStatus::Submitted, 'submitted_at' => now()]);
    }

    private function document(Project $project, int $version, ?array $products)
    {
        return $project->documents()->create(['uploaded_by_user_id' => $project->principal_student_id,
            'original_name' => 'qa.pdf', 'stored_path' => 'qa/'.$project->id.'/'.$version.'.pdf',
            'mime_type' => 'application/pdf', 'size_bytes' => 100, 'version_number' => $version,
            'product_classifications' => $products]);
    }
}
