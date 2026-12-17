<?php

namespace Tests\Feature\Projects;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectDecision;
use App\Models\ProjectLifecycleEvent as Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectProgressTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;
    private User $owner;
    private User $lecturer;
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo(now()->setDate(2026, 12, 16)->setTime(10, 0));
        $this->owner = User::factory()->create(['role' => UserRole::Student]);
        $this->lecturer = User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => now()]);
        $this->staff = User::factory()->create(['role' => UserRole::SchoolStaff]);
        $this->project = Project::create([
            'title' => 'Tiến độ thử nghiệm', 'principal_student_id' => $this->owner->id,
            'supervisor_lecturer_id' => $this->lecturer->id, 'status' => ProjectStatus::Received, 'submitted_at' => now(),
        ]);
        $this->project->forceFill(['lifecycle_stage' => 'in_progress', 'execution_started_on' => '2026-12-15',
            'current_due_on' => '2027-02-05', 'original_due_on' => '2027-02-05'])->save();
        $document = $this->project->documents()->create([
            'original_name' => 'proposal.pdf', 'stored_path' => 'fixture/proposal.pdf', 'mime_type' => 'application/pdf',
            'size_bytes' => 10, 'version_number' => 1, 'uploaded_by_user_id' => $this->owner->id,
        ]);
        $decision = ProjectDecision::create([
            'decision_number' => 'QD-PROGRESS', 'decision_type' => ProjectDecision::ASSIGNMENT, 'subject' => 'Giao nhiệm vụ',
            'issuing_authority' => 'Trường', 'issued_on' => today(), 'original_name' => 'qd.pdf', 'stored_path' => 'fixture/qd.pdf',
            'mime_type' => 'application/pdf', 'size_bytes' => 10, 'recorded_by_user_id' => $this->staff->id, 'recorded_at' => now(),
        ]);
        $link = $decision->links()->create(['project_id' => $this->project->id, 'approved_document_id' => $document->id]);
        $contract = $this->project->contracts()->create([
            'assignment_link_id' => $link->id, 'contract_number' => 'HD-PROGRESS', 'contract_title' => 'Hợp đồng',
            'signed_on' => today(), 'original_name' => 'hd.pdf', 'stored_path' => 'fixture/hd.pdf',
            'mime_type' => 'application/pdf', 'size_bytes' => 10, 'recorded_by_user_id' => $this->staff->id, 'recorded_at' => now(),
        ]);
        $this->project->lifecycleEvents()->create([
            'event_type' => Event::EXECUTION_STARTED, 'to_stage' => 'in_progress', 'assignment_link_id' => $link->id,
            'contract_id' => $contract->id, 'changed_by_user_id' => $this->staff->id, 'occurred_at' => now(),
        ]);
    }

    public function test_plan_validation_eligibility_and_duplicate_submission(): void
    {
        $this->actingAs($this->owner)->get($this->url('show'))->assertOk()->assertSee('Nộp kế hoạch');
        $invalid = $this->planData();
        $invalid['milestones'][0]['planned_due_on'] = '2027-02-06';
        $this->post($this->url('plans.store'), $invalid)->assertSessionHasErrors('progress');
        $invalid['milestones'][0]['planned_due_on'] = '2026-12-14';
        $this->post($this->url('plans.store'), $invalid)->assertSessionHasErrors('milestones.0.planned_due_on');
        $this->assertDatabaseCount('project_milestones', 0);
        $this->project->forceFill(['lifecycle_stage' => null])->save();
        $this->post($this->url('plans.store'), $this->planData())->assertSessionHasErrors('progress');
        $this->project->forceFill(['lifecycle_stage' => 'in_progress'])->save();
        $this->post($this->url('plans.store'), $this->planData())->assertSessionHasNoErrors();
        $this->post($this->url('plans.store'), $this->planData())->assertSessionHasErrors('progress');
        $this->assertDatabaseCount('project_milestones', 1);
        $this->assertEquals($this->project->documents()->sole()->id, $this->plans()->sole()->milestones()->sole()->baseline_document_id);
    }

    public function test_pending_or_returned_plan_does_not_displace_confirmed_version(): void
    {
        $first = $this->submitPlan();
        $this->reviewPlan($first);
        $second = $this->submitPlan($first->id, 'Mốc mới đang chờ');
        $this->actingAs($this->lecturer)->post($this->url('plans.review', $second), ['outcome' => 'returned'])
            ->assertSessionHasErrors('feedback');
        $this->reviewPlan($second, 'returned');
        $this->actingAs($this->lecturer)->post($this->url('plans.review', $second), ['outcome' => 'confirmed'])
            ->assertSessionHasErrors('progress');

        $member = User::factory()->create(['role' => UserRole::Student]);
        $this->project->members()->create(['user_id' => $member->id, 'name' => $member->name, 'email' => $member->email]);
        $this->actingAs($member)->get($this->url('show'))->assertOk()->assertSee('Mốc cũ')->assertDontSee('Mốc mới đang chờ');
        $this->post($this->url('plans.store'), $this->planData($second->id))->assertForbidden();
        $this->post($this->url('plans.review', $second), ['outcome' => 'confirmed'])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))->get($this->url('show'))->assertForbidden();
        $third = $this->submitPlan($second->id, 'Mốc được thay thế');
        $this->reviewPlan($third);
        $this->actingAs($member)->get($this->url('show'))->assertSee('Mốc được thay thế')->assertDontSee('Mốc cũ');
        $this->assertDatabaseCount('project_milestones', 3);
    }

    public function test_only_supervisor_can_review_updates_and_private_files_are_scoped(): void
    {
        $plan = $this->submitPlan();
        $this->reviewPlan($plan);
        $milestone = $plan->milestones()->sole();
        $this->actingAs($this->owner)->post($this->url('updates.store', $milestone), [
            'reported_status' => 'in_progress', 'achieved_results' => 'Kết quả mốc',
            'difficulties' => 'Khó khăn', 'next_actions' => 'Công việc tiếp theo',
            'file' => UploadedFile::fake()->create('proof.pdf', 1, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $update = $milestone->updates()->sole();
        $this->actingAs($this->staff)->post($this->url('updates.review', $milestone, $update), ['outcome' => 'confirmed'])
            ->assertForbidden();
        $this->actingAs($this->lecturer)->post($this->url('updates.review', $milestone, $update), ['outcome' => 'confirmed'])
            ->assertSessionHasNoErrors();
        $this->post($this->url('updates.review', $milestone, $update), ['outcome' => 'confirmed'])->assertSessionHasErrors('progress');
        $this->get($this->url('updates.download', $milestone, $update))->assertDownload('proof.pdf');
        $other = Project::create(['title' => 'Ngoài phạm vi', 'principal_student_id' => $this->owner->id,
            'supervisor_lecturer_id' => $this->lecturer->id, 'status' => ProjectStatus::Received, 'submitted_at' => now()]);
        $this->get(route('progress.updates.download', [$other, $milestone, $update]))->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => now()]))
            ->get($this->url('show'))->assertForbidden();
    }

    public function test_monthly_suggestions_clip_first_and_last_period_and_cancellation_is_audited(): void
    {
        $this->actingAs($this->staff)->get($this->url('show'))->assertSee('2026-12-15')->assertSee('2027-02-05');
        $this->post($this->url('periods.store'), ['month' => '2027-03', 'due_at' => '2027-03-06T15:00'])
            ->assertSessionHasErrors('progress');
        $period = $this->period(false);
        $this->assertSame('2026-12-15', $period->period_start_on->toDateString());
        $this->assertSame('2026-12-31', $period->period_end_on->toDateString());
        $this->post($this->url('periods.store'), ['month' => '2026-12', 'due_at' => '2026-12-29T15:00'])->assertSessionHasErrors('progress');
        $this->actingAs($this->owner)->get($this->url('show'))->assertDontSee('Tháng 12/2026');
        $this->actingAs($this->staff)->post($this->url('periods.publish', $period))->assertSessionHasNoErrors();
        $this->post($this->url('periods.publish', $period))->assertSessionHasErrors('progress');
        $this->post($this->url('periods.cancel', $period), ['reason' => 'Dừng kỳ'])->assertSessionHasNoErrors();
        $this->assertSame($this->staff->id, $period->fresh()->published_by_user_id);
        $this->assertSame($this->staff->id, $period->fresh()->cancelled_by_user_id);
        $this->actingAs($this->owner)->get($this->url('show'))->assertSee('Dừng kỳ');
    }

    public function test_ordered_reviews_retries_beyond_three_and_snapshot_history(): void
    {
        $plan = $this->submitPlan();
        $this->reviewPlan($plan);
        $milestone = $plan->milestones()->sole();
        $period = $this->period();
        $this->actingAs($this->owner)->post($this->url('updates.store', $milestone), [
            'reported_status' => 'in_progress', 'achieved_results' => 'Kết quả lúc nộp',
        ])->assertSessionHasNoErrors();
        $previous = 0;
        for ($number = 1; $number <= 4; $number++) {
            $this->actingAs($this->owner)->post($this->url('reports.store', $period), $this->reportData($plan->id, $previous))
                ->assertSessionHasNoErrors();
            $report = $period->reports()->latest('id')->firstOrFail();
            $this->assertSame($number, $report->attempt_number);
            $this->post($this->url('reports.store', $period), $this->reportData($plan->id, $report->id))
                ->assertSessionHasErrors('progress');
            $reviewUrl = $this->url('reports.review', $period, $report);
            $this->actingAs($this->staff)->post($reviewUrl, ['outcome' => 'confirmed'])->assertSessionHasErrors('progress');
            $this->actingAs($this->lecturer)->post($reviewUrl, ['outcome' => 'confirmed'])->assertSessionHasNoErrors();
            $this->post($reviewUrl, ['outcome' => 'confirmed'])->assertSessionHasErrors('progress');
            $this->actingAs($this->staff)->post($reviewUrl, $number < 4
                ? ['outcome' => 'returned', 'feedback' => 'Bổ sung kết quả'] : ['outcome' => 'confirmed'])->assertSessionHasNoErrors();
            $previous = $report->id;
        }
        $this->actingAs($this->owner)->post($this->url('updates.store', $milestone), [
            'reported_status' => 'completed', 'achieved_results' => 'Kết quả mới',
        ])->assertSessionHasNoErrors();
        $first = $period->reports()->orderBy('attempt_number')->firstOrFail();
        $snapshot = $first->items()->sole();
        $this->assertSame('Mốc cũ', $snapshot->planned_work_snapshot['title']);
        $this->assertSame('Kết quả lúc nộp', $snapshot->achieved_output);
        $this->assertSame(1, $first->attempt_number);
        $this->assertDatabaseCount('project_progress_reviews', 8);
        $this->get($this->url('show'))->assertOk()->assertSee('Lượt 4 · Đã tiếp nhận');
        $this->get($this->url('reports.download', $period, $first))->assertDownload('report.pdf');
    }

    public function test_closed_unpublished_cancelled_expired_and_outdated_plan_block_reports(): void
    {
        $plan = $this->submitPlan();
        $this->reviewPlan($plan);
        $period = $this->period(false);
        $this->actingAs($this->owner)->post($this->url('reports.store', $period), $this->reportData($plan->id))->assertSessionHasErrors('progress');
        $this->actingAs($this->staff)->post($this->url('periods.publish', $period))->assertSessionHasNoErrors();
        $new = $this->submitPlan($plan->id);
        $this->reviewPlan($new);
        $this->actingAs($this->owner)->post($this->url('reports.store', $period), $this->reportData($plan->id))->assertSessionHasErrors('progress');
        $this->post($this->url('reports.store', $period), $this->reportData($new->id))->assertSessionHasNoErrors();
        $report = $period->reports()->sole();
        $this->actingAs($this->lecturer)->post($this->url('reports.review', $period, $report), [
            'outcome' => 'returned', 'feedback' => 'Bổ sung nội dung',
        ])->assertSessionHasNoErrors();
        $this->travel(14)->days();
        $this->actingAs($this->owner)->post($this->url('reports.store', $period), $this->reportData($new->id, $report->id))
            ->assertSessionHasErrors('progress');
        $this->travelBack();
        $this->actingAs($this->staff)->post($this->url('periods.cancel', $period), ['reason' => 'Hủy đợt'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->post($this->url('reports.store', $period), $this->reportData($new->id, $report->id))
            ->assertSessionHasErrors('progress');
        $this->assertDatabaseCount('project_progress_reports', 1);
        $this->assertCount(1, Storage::disk('local')->allFiles('progress'));
    }

    private function url(string $name, mixed ...$ids): string
    {
        return route('progress.'.$name, [$this->project, ...$ids]);
    }

    private function plans()
    {
        return $this->project->lifecycleEvents()->where('event_type', Event::PLAN_SUBMITTED);
    }

    private function planData(int $previous = 0, string $title = 'Mốc cũ'): array
    {
        return ['previous_plan_id' => $previous, 'milestones' => [[
            'title' => $title, 'description' => 'Đề cương thử nghiệm', 'expected_output' => 'Nguồn thử',
            'planned_start_on' => '2026-12-15', 'planned_due_on' => '2026-12-28',
        ]]];
    }

    private function submitPlan(int $previous = 0, string $title = 'Mốc cũ'): Event
    {
        $this->actingAs($this->owner)->post($this->url('plans.store'), $this->planData($previous, $title))->assertSessionHasNoErrors();

        return $this->plans()->latest('id')->firstOrFail();
    }

    private function reviewPlan(Event $plan, string $outcome = 'confirmed'): void
    {
        $this->actingAs($this->lecturer)->post($this->url('plans.review', $plan), [
            'outcome' => $outcome, 'feedback' => 'Nhận xét kế hoạch',
        ])->assertSessionHasNoErrors();
    }

    private function period(bool $published = true)
    {
        $this->actingAs($this->staff)->post($this->url('periods.store'), [
            'month' => '2026-12', 'due_at' => '2026-12-29T15:00',
        ])->assertSessionHasNoErrors();
        $period = $this->project->progressPeriods()->sole();
        if ($published) {
            $this->post($this->url('periods.publish', $period))->assertSessionHasNoErrors();
        }

        return $period;
    }

    private function reportData(int $plan, int $previous = 0): array
    {
        return ['plan_id' => $plan, 'previous_report_id' => $previous, 'summary' => 'Tóm tắt báo cáo',
            'file' => UploadedFile::fake()->create('report.pdf', 1, 'application/pdf')];
    }
}
