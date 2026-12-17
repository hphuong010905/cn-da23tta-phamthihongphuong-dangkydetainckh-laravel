<?php

namespace Tests\Feature\SchoolStaff;

use App\Enums\ProjectStatus;
use App\Enums\ReviewScheduleEventType;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ProjectDetailInterfaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-02 08:00:00', 'Asia/Ho_Chi_Minh'));
        $this->actingAs($this->user(UserRole::SchoolStaff));
    }

    public function test_staff_page_has_three_server_rendered_tabs_with_overview_selected_by_default(): void
    {
        $project = $this->project(ProjectStatus::Submitted);

        $response = $this->get($this->showUrl($project))->assertOk()
            ->assertSee('aria-label="Nội dung hồ sơ"', false)
            ->assertSee('id="tab-overview"', false)
            ->assertSee('id="tab-review"', false)
            ->assertSee('id="tab-history"', false)
            ->assertSee('Tình trạng xử lý hiện tại')
            ->assertSee('Tiếp nhận hồ sơ')
            ->assertSee('Yêu cầu bổ sung')
            ->assertSee('name="_token"', false)
            ->assertSee('id="supplementation-form"', false)
            ->assertSee('Chưa có lịch')
            ->assertSee('Cần tiếp nhận hồ sơ trước khi ghi kết quả hội đồng');
        $this->assertStringNotContainsString('hidden', $this->byId($response, 'tab-overview')->getAttribute('class'));
        $this->assertStringContainsString('hidden', $this->byId($response, 'tab-review')->getAttribute('class'));
        $this->assertFalse($this->byId($response, 'supplementation-form')->hasAttribute('open'));
    }

    public function test_tab_query_is_whitelisted_and_history_groups_are_collapsed(): void
    {
        $project = $this->project();

        $review = $this->get($this->showUrl($project, 'review'))->assertOk();
        $review->assertSee('id="schedule-create-form"', false)
            ->assertSee('Chưa có lịch thẩm định. Cần lập lịch trước khi ghi kết quả hội đồng.')
            ->assertDontSee('id="result-create-form"', false);
        $this->assertStringNotContainsString('hidden', $this->byId($review, 'tab-review')->getAttribute('class'));
        $this->assertStringContainsString('hidden', $this->byId($review, 'tab-overview')->getAttribute('class'));
        $this->assertFalse($this->byId($review, 'schedule-create-form')->hasAttribute('open'));

        $history = $this->get($this->showUrl($project, 'history'))->assertOk();
        $history->assertSee('Lịch sử xử lý hồ sơ')
            ->assertSee('Yêu cầu bổ sung và nộp lại')
            ->assertSee('Lịch sử lập, đổi và hủy lịch')
            ->assertSee('Lịch sử kết quả hội đồng');
        $this->assertStringNotContainsString('hidden', $this->byId($history, 'tab-history')->getAttribute('class'));

        $invalid = $this->get($this->showUrl($project, '<script>'))->assertOk()->assertDontSee('<script>', false);
        $this->assertStringNotContainsString('hidden', $this->byId($invalid, 'tab-overview')->getAttribute('class'));
    }

    public function test_invalid_supplementation_reopens_its_form_and_preserves_old_input(): void
    {
        $project = $this->project(ProjectStatus::Submitted);
        $note = str_repeat('N', 5001);
        $response = $this->followingRedirects()->from($this->showUrl($project))->post(route('school-staff.projects.supplementation-requests.store', $project), [
            'ui_form' => 'supplementation',
            'note' => $note,
        ])->assertOk()
            ->assertSee('id="supplementation-form"', false)
            ->assertSee($note, false)
            ->assertSee('Nội dung yêu cầu bổ sung không được vượt quá');
        $this->assertTrue($this->byId($response, 'supplementation-form')->hasAttribute('open'));
        $this->assertStringNotContainsString('hidden', $this->byId($response, 'tab-overview')->getAttribute('class'));
    }

    public function test_invalid_schedule_opens_only_its_form_on_review_tab_with_old_values(): void
    {
        $project = $this->project();
        $project->reviewScheduleEvents()->create([
            'version_number' => 1,
            'event_type' => ReviewScheduleEventType::Scheduled,
            'scheduled_at' => '2026-11-03 09:30:00',
            'location' => 'Phòng cũ',
            'recorded_by_user_id' => auth()->id(),
            'created_at' => now(),
        ]);

        $this->from($this->showUrl($project, 'review'))
            ->post(route('school-staff.projects.review-schedule.reschedule', $project), [
                'ui_form' => 'schedule-reschedule',
                'expected_version' => 1,
                'scheduled_at' => '2026-11-01T10:00',
                'location' => 'Phòng mới đánh dấu',
                'note' => 'Lý do đánh dấu',
            ])->assertSessionHasErrors('scheduled_at');

        $response = $this->get($this->showUrl($project))
            ->assertOk()
            ->assertSee('id="schedule-reschedule-form"', false)
            ->assertSee('value="Phòng mới đánh dấu"', false)
            ->assertSee('Lý do đánh dấu');
        $this->assertStringNotContainsString('hidden', $this->byId($response, 'tab-review')->getAttribute('class'));
        $this->assertTrue($this->byId($response, 'schedule-reschedule-form')->hasAttribute('open'));
        $this->assertFalse($this->byId($response, 'schedule-cancel-form')->hasAttribute('open'));
    }

    public function test_schedule_success_keeps_review_tab_and_cancelled_schedule_offers_a_new_schedule(): void
    {
        $project = $this->project();
        $this->post(route('school-staff.projects.review-schedule.store', $project), [
            'ui_form' => 'schedule-create',
            'expected_version' => 0,
            'scheduled_at' => '2026-11-03T09:30',
            'location' => 'Phòng họp A',
        ])->assertRedirect(route('school-staff.projects.show', $project))
            ->assertSessionHas('ui_tab', 'review');

        $response = $this->get($this->showUrl($project))->assertOk()
            ->assertSee('03/11/2026 09:30')
            ->assertSee('Phòng họp A')
            ->assertSee('name="expected_version" value="1"', false);
        $this->assertStringNotContainsString('hidden', $this->byId($response, 'tab-review')->getAttribute('class'));
        $this->assertFalse($this->byId($response, 'schedule-reschedule-form')->hasAttribute('open'));

        $this->post(route('school-staff.projects.review-schedule.cancel', $project), [
            'ui_form' => 'schedule-cancel',
            'expected_version' => 1,
            'note' => 'Lý do hủy',
        ])->assertSessionHas('ui_tab', 'review');
        $this->get($this->showUrl($project))->assertOk()
            ->assertSee('Lịch đã hủy')
            ->assertSee('Lập lịch mới')
            ->assertSee('name="expected_version" value="2"', false);
    }

    public function test_invalid_result_opens_its_form_and_successful_actions_keep_review_tab(): void
    {
        $project = $this->project();
        $this->scheduled($project);
        $this->from($this->showUrl($project, 'review'))
            ->post(route('school-staff.projects.review-results.store', $project), [
                'ui_form' => 'result-create',
                'expected_version' => 0,
                'reviewed_on' => '2026-11-02',
                'outcome' => 'passed',
                'conclusion' => '',
                'source_reference' => 'Căn cứ đánh dấu',
            ])->assertSessionHasErrors('conclusion');

        $response = $this->get($this->showUrl($project))
            ->assertOk()
            ->assertSee('id="result-create-form"', false)
            ->assertSee('value="Căn cứ đánh dấu"', false);
        $this->assertStringNotContainsString('hidden', $this->byId($response, 'tab-review')->getAttribute('class'));
        $this->assertTrue($this->byId($response, 'result-create-form')->hasAttribute('open'));

        $this->post(route('school-staff.projects.review-results.store', $project), [
            'ui_form' => 'result-create',
            'expected_version' => 0,
            'reviewed_on' => '2026-11-02',
            'outcome' => 'passed',
            'conclusion' => 'Kết luận hợp lệ',
            'source_reference' => 'Biên bản hợp lệ',
            'meeting_completed_confirmation' => '1',
        ])->assertRedirect(route('school-staff.projects.show', $project))
            ->assertSessionHas('ui_tab', 'review');

        $response = $this->get($this->showUrl($project))->assertOk()
            ->assertSee('Công bố cho sinh viên')
            ->assertSee('Chỉnh sửa kết quả chưa công bố')
            ->assertSee('Sau khi công bố, kết quả sẽ bị khóa')
            ->assertSee('name="expected_version" value="1"', false);
        $this->assertStringNotContainsString('hidden', $this->byId($response, 'tab-review')->getAttribute('class'));
    }

    public function test_validation_messages_are_inside_the_reopened_schedule_and_result_forms(): void
    {
        $project = $this->project();
        $schedule = $this->followingRedirects()->from($this->showUrl($project, 'review'))
            ->post(route('school-staff.projects.review-schedule.store', $project), [
                'ui_form' => 'schedule-create',
                'expected_version' => 0,
                'scheduled_at' => '2026-11-01T09:00',
                'location' => 'Phòng A',
            ])->assertOk();
        $this->assertFormError($schedule, 'schedule-create-form');

        $this->scheduled($project);
        $result = $this->followingRedirects()->from($this->showUrl($project, 'review'))
            ->post(route('school-staff.projects.review-results.store', $project), [
                'ui_form' => 'result-create',
                'expected_version' => 0,
                'reviewed_on' => '2026-11-02',
                'outcome' => 'passed',
                'conclusion' => '',
                'source_reference' => 'Biên bản A',
            ])->assertOk();
        $this->assertFormError($result, 'result-create-form');
    }

    private function user(UserRole $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'approved_at' => $role === UserRole::Lecturer ? now() : null,
        ]);
    }

    private function project(ProjectStatus $status = ProjectStatus::Received): Project
    {
        return Project::create([
            'principal_student_id' => $this->user(UserRole::Student)->id,
            'supervisor_lecturer_id' => $this->user(UserRole::Lecturer)->id,
            'title' => 'Đề tài kiểm tra giao diện',
            'status' => $status,
            'submitted_at' => now(),
        ]);
    }

    private function scheduled(Project $project): void
    {
        $project->reviewScheduleEvents()->create([
            'version_number' => 1,
            'event_type' => ReviewScheduleEventType::Scheduled,
            'scheduled_at' => '2026-11-02 07:00:00',
            'location' => 'Phòng thẩm định',
            'recorded_by_user_id' => auth()->id(),
            'created_at' => now(),
        ]);
    }

    private function showUrl(Project $project, ?string $tab = null): string
    {
        return route('school-staff.projects.show', array_filter(['project' => $project, 'tab' => $tab]));
    }

    private function byId(TestResponse $response, string $id): DOMElement
    {
        $document = new DOMDocument;
        @$document->loadHTML($response->getContent());
        $element = (new DOMXPath($document))->query('//*[@id="'.$id.'"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $element);

        return $element;
    }

    private function assertFormError(TestResponse $response, string $formId): void
    {
        $details = $this->byId($response, $formId);
        $this->assertTrue($details->hasAttribute('open'));
        $errorFound = false;
        foreach ($details->getElementsByTagName('p') as $paragraph) {
            $errorFound = $errorFound || str_contains($paragraph->getAttribute('class'), 'text-red-700');
        }
        $this->assertTrue($errorFound, 'Validation error should appear inside the reopened form.');
    }
}
