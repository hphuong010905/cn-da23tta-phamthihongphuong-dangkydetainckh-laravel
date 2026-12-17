<?php

namespace Tests\Feature\SchoolStaff;

use App\Enums\InAppNotificationType;
use App\Enums\ProjectStatus;
use App\Enums\ReviewOutcome;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectPostReviewRequest;
use App\Models\ProjectReviewMinute;
use App\Models\ProjectReviewMinuteResult;
use App\Models\ProjectReviewResult;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class Be04cStaffWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_request_revision_migration_has_columns_and_replaces_the_old_unique_index(): void
    {
        $table = 'project_post_review_requests';
        $this->assertTrue(Schema::hasColumns($table, [
            'revision_number', 'superseded_at', 'superseded_by_user_id', 'supersedes_request_id',
        ]));
        $indexes = collect(Schema::getIndexes($table))->keyBy('name');
        $this->assertTrue($indexes->has('ppr_project_round_revision_unique'));
        $this->assertSame(['project_id', 'round_number', 'revision_number'],
            $indexes->get('ppr_project_round_revision_unique')['columns']);
        $this->assertTrue($indexes->has('ppr_supersedes_unique'));
        $this->assertFalse($indexes->has('ppr_project_round_unique'));
        $foreignKeys = collect(Schema::getForeignKeys($table));
        $this->assertTrue($foreignKeys->contains(fn ($key) => $key['columns'] === ['superseded_by_user_id']
            && $key['foreign_table'] === 'users'));
        $this->assertTrue($foreignKeys->contains(fn ($key) => $key['columns'] === ['supersedes_request_id']
            && $key['foreign_table'] === $table));
    }

    public function test_revision_migration_can_roll_back_empty_history_and_reapply_on_sqlite(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project();
        $result = $this->reviewResult($project);
        $minute = $this->minute($staff, [$result]);
        $this->post(route('school-staff.projects.post-review-requests.store', $project), $this->requestData($minute))
            ->assertRedirect();
        $requestId = ProjectPostReviewRequest::firstOrFail()->id;

        $migration = require database_path('migrations/2026_11_12_000007_add_revisions_to_project_post_review_requests_table.php');
        $migration->down();
        $this->assertFalse(Schema::hasColumn('project_post_review_requests', 'revision_number'));
        $this->assertTrue(collect(Schema::getIndexes('project_post_review_requests'))
            ->contains('name', 'ppr_project_round_unique'));
        $this->assertDatabaseHas('project_post_review_requests', ['id' => $requestId, 'round_number' => 1]);

        $migration->up();
        $this->assertTrue(Schema::hasColumn('project_post_review_requests', 'revision_number'));
        $this->assertDatabaseHas('project_post_review_requests', ['id' => $requestId, 'revision_number' => 1]);
    }

    public function test_staff_records_one_private_minute_for_results_from_two_projects_and_downloads_it(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $first = $this->reviewResult($this->project());
        $second = $this->reviewResult($this->project());

        $this->actingAs($staff)->get(route('school-staff.review-minutes.create'))
            ->assertOk()->assertSee($first->project->title)->assertSee($second->project->title);
        $this->post(route('school-staff.review-minutes.store'), $this->minuteData([$first, $second]))
            ->assertRedirect();

        $minute = ProjectReviewMinute::firstOrFail();
        $this->assertSame($staff->id, $minute->recorded_by_user_id);
        $this->assertNotNull($minute->recorded_at);
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $minute->resultLinks()->pluck('project_review_result_id')->all());
        $this->assertDatabaseCount('project_review_minutes', 1);
        $this->assertDatabaseCount('project_review_minute_results', 2);
        $this->assertSame(storage_path('app/private'), config('filesystems.disks.local.root'));
        Storage::disk('local')->assertExists($minute->stored_path);
        $this->get(route('school-staff.review-minutes.show', $minute))
            ->assertOk()->assertSee($minute->original_name)->assertDontSee($minute->stored_path);
        $this->get(route('school-staff.projects.show', $first->project))
            ->assertOk()->assertSee('BB-TEST')->assertDontSee($minute->stored_path);
        $this->get(route('school-staff.review-minutes.download', $minute))
            ->assertOk()->assertDownload($minute->original_name);
    }

    public function test_guest_student_lecturer_and_admin_cannot_use_minute_routes(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $result = $this->reviewResult($this->project());
        $minute = $this->minute($staff, [$result]);
        $payload = $this->minuteData([$result]);
        auth()->logout();
        $this->post(route('school-staff.review-minutes.store'), $payload)->assertRedirect(route('login'));
        $this->get(route('school-staff.review-minutes.download', $minute))->assertRedirect(route('login'));

        foreach ([UserRole::Student, UserRole::Lecturer, UserRole::Admin] as $role) {
            $this->actingAs($this->user($role))
                ->post(route('school-staff.review-minutes.store'), $this->minuteData([$result]))->assertForbidden();
            $this->get(route('school-staff.review-minutes.create'))->assertForbidden();
            $this->get(route('school-staff.review-minutes.show', $minute))->assertForbidden();
            $this->get(route('school-staff.review-minutes.download', $minute))->assertForbidden();
        }
        $this->assertDatabaseCount('project_review_minutes', 1);
    }

    public function test_minute_file_is_required_and_limited_to_pdf_or_docx_under_ten_mib(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $result = $this->reviewResult($this->project());
        $this->actingAs($staff);
        foreach ([
            null,
            UploadedFile::fake()->create('notes.txt', 1, 'text/plain'),
            UploadedFile::fake()->create('large.pdf', 10241, 'application/pdf'),
        ] as $file) {
            $this->post(route('school-staff.review-minutes.store'), array_replace($this->minuteData([$result]), [
                'minute_file' => $file,
            ]))->assertSessionHasErrors('minute_file');
        }
        $this->assertDatabaseCount('project_review_minutes', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('review-minutes'));
    }

    public function test_invalid_review_result_input_can_be_redisplayed_without_server_error(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $result = $this->reviewResult($this->project());
        $createUrl = route('school-staff.review-minutes.create');

        foreach ([
            ['not-an-array', 'review_result_ids', 'Danh sách kết quả hội đồng không hợp lệ.'],
            [[[$result->id], true], 'review_result_ids.0', 'Kết quả hội đồng được chọn không hợp lệ.'],
        ] as [$invalidIds, $errorKey, $errorMessage]) {
            $payload = [
                'review_result_ids' => $invalidIds,
                'minute_file' => UploadedFile::fake()->create('bien-ban.pdf', 100, 'application/pdf'),
            ];
            $this->actingAs($staff)->from($createUrl)
                ->post(route('school-staff.review-minutes.store'), $payload)
                ->assertRedirect($createUrl)
                ->assertSessionHasErrors([$errorKey => $errorMessage]);

            $this->from($createUrl)->followingRedirects()
                ->post(route('school-staff.review-minutes.store'), [
                    'review_result_ids' => $invalidIds,
                    'minute_file' => UploadedFile::fake()->create('bien-ban.pdf', 100, 'application/pdf'),
                ])
                ->assertOk()
                ->assertSee('Vui lòng kiểm tra lại biểu mẫu và chọn lại tệp.')
                ->assertDontSee('value="'.$result->id.'" checked', false);
        }

        $this->assertDatabaseCount('project_review_minutes', 0);
    }

    public function test_invalid_minute_text_input_can_be_redisplayed_without_creating_a_file(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $result = $this->reviewResult($this->project());
        $createUrl = route('school-staff.review-minutes.create');
        $storeUrl = route('school-staff.review-minutes.store');

        foreach (['reference_code', 'source_reference', 'meeting_on', 'meeting_location'] as $field) {
            $this->actingAs($staff)->from($createUrl)
                ->post($storeUrl, array_replace($this->minuteData([$result]), [
                    $field => ['nested' => ['invalid']],
                ]))
                ->assertRedirect($createUrl)
                ->assertSessionHasErrors($field);

            $this->from($createUrl)->followingRedirects()
                ->post($storeUrl, array_replace($this->minuteData([$result]), [
                    $field => ['nested' => ['invalid']],
                ]))
                ->assertOk()
                ->assertSee('Vui lòng kiểm tra lại biểu mẫu và chọn lại tệp.')
                ->assertSee('value="'.$result->id.'" checked', false);
        }

        $this->assertDatabaseCount('project_review_minutes', 0);
        $this->assertDatabaseCount('project_review_minute_results', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('review-minutes'));
    }

    public function test_valid_multiple_result_selections_survive_another_validation_error(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $first = $this->reviewResult($this->project());
        $second = $this->reviewResult($this->project());
        $createUrl = route('school-staff.review-minutes.create');

        $this->actingAs($staff)->from($createUrl)->followingRedirects()
            ->post(route('school-staff.review-minutes.store'), [
                'review_result_ids' => [(string) $first->id, (string) $second->id],
                'reference_code' => 'BB-OLD-STRING',
                'source_reference' => 'Nguồn kiểm thử',
                'meeting_on' => '2026-11-10',
                'meeting_location' => 'Phòng kiểm thử',
            ])
            ->assertOk()
            ->assertSee('Vui lòng kiểm tra lại biểu mẫu và chọn lại tệp.')
            ->assertSee('value="'.$first->id.'" checked', false)
            ->assertSee('value="'.$second->id.'" checked', false)
            ->assertSee('value="BB-OLD-STRING"', false)
            ->assertSee('value="Nguồn kiểm thử"', false)
            ->assertSee('value="2026-11-10"', false)
            ->assertSee('value="Phòng kiểm thử"', false);
    }

    public function test_missing_and_superseded_results_cannot_be_linked_to_minute(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project();
        $old = $this->reviewResult($project);
        $this->reviewResult($project, version: 2);

        $this->actingAs($staff)->post(route('school-staff.review-minutes.store'), $this->minuteData([$old]))
            ->assertSessionHasErrors('review_minute');
        $this->post(route('school-staff.review-minutes.store'), $this->minuteData([999999]))
            ->assertSessionHasErrors('review_minute');
        $this->assertDatabaseCount('project_review_minutes', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('review-minutes'));
    }

    public function test_failed_minute_link_rolls_back_database_and_deletes_private_file(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $result = $this->reviewResult($this->project());
        ProjectReviewMinuteResult::creating(fn () => throw new RuntimeException('Simulated link failure'));

        try {
            $this->withoutExceptionHandling()->actingAs($staff)
                ->post(route('school-staff.review-minutes.store'), $this->minuteData([$result]));
            $this->fail('Expected link failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated link failure', $exception->getMessage());
        } finally {
            ProjectReviewMinuteResult::flushEventListeners();
        }

        $this->assertDatabaseCount('project_review_minutes', 0);
        $this->assertDatabaseCount('project_review_minute_results', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('review-minutes'));
    }

    public function test_request_requires_current_published_passed_result_and_matching_minute_and_document(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $failed = $this->reviewResult($this->project(), ReviewOutcome::Failed);
        $unpublished = $this->reviewResult($this->project(), published: false);
        $valid = $this->reviewResult($this->project());
        $minute = $this->minute($staff, [$failed, $unpublished, $valid]);
        $url = fn (ProjectReviewResult $result) => route('school-staff.projects.post-review-requests.store', $result->project_id);

        $this->actingAs($staff)->post($url($failed), $this->requestData($minute))
            ->assertSessionHasErrors('post_review_request');
        $this->post($url($unpublished), $this->requestData($minute))
            ->assertSessionHasErrors('post_review_request');

        $foreign = $this->reviewResult($this->project());
        $this->post($url($foreign), $this->requestData($minute))
            ->assertSessionHasErrors('post_review_request');
        $this->post($url($valid), $this->requestData($minute, [
            'basis_review_result_id' => $foreign->id,
            'baseline_document_id' => $foreign->reviewed_document_id,
        ]))->assertSessionHasErrors(['basis_review_result_id', 'baseline_document_id']);

        $noDocument = $this->reviewResult($this->project(), document: false);
        $noDocumentMinute = $this->minute($staff, [$noDocument]);
        $this->post($url($noDocument), $this->requestData($noDocumentMinute))
            ->assertSessionHasErrors('post_review_request');
        $this->assertDatabaseCount('project_post_review_requests', 0);
    }

    public function test_newer_unpublished_history_cannot_replace_the_existing_published_basis(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project();
        $published = $this->reviewResult($project);
        $legacy = $this->reviewResult($project, published: false, version: 2);
        $this->actingAs($staff)->post(route('school-staff.review-minutes.store'), $this->minuteData([$legacy]))
            ->assertSessionHasErrors('review_minute');

        $url = route('school-staff.projects.post-review-requests.store', $project);
        $minute = $this->minute($staff, [$published]);
        $this->post($url, $this->requestData($minute))->assertSessionHasNoErrors();
        $this->assertSame($published->id, ProjectPostReviewRequest::sole()->basis_review_result_id);
    }

    public function test_newer_failed_correction_blocks_post_review_request(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project();
        $this->reviewResult($project);
        $correction = $this->reviewResult($project, ReviewOutcome::Failed, version: 2);
        $minute = $this->minute($staff, [$correction]);

        $this->post(route('school-staff.projects.post-review-requests.store', $project), $this->requestData($minute))
            ->assertSessionHasErrors('post_review_request');
        $this->assertDatabaseCount('project_post_review_requests', 0);
    }

    public function test_invalid_post_review_old_input_can_be_redisplayed_without_creating_a_request(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project();
        $result = $this->reviewResult($project);
        $minute = $this->minute($staff, [$result]);
        $showUrl = route('school-staff.projects.show', ['project' => $project, 'tab' => 'review']);
        $storeUrl = route('school-staff.projects.post-review-requests.store', $project);

        foreach ([
            ['instructions' => ['nested' => ['invalid']]],
            ['due_at' => ['nested' => ['invalid']]],
            ['internal_note' => ['nested' => ['invalid']]],
            [
                'instructions' => ['invalid'],
                'due_at' => ['invalid'],
                'internal_note' => ['invalid'],
            ],
            ['project_review_minute_id' => ['invalid']],
        ] as $invalidFields) {
            $this->actingAs($staff)->from($showUrl)
                ->post($storeUrl, $this->requestData($minute, $invalidFields))
                ->assertRedirect($showUrl)
                ->assertSessionHasErrors(array_keys($invalidFields));

            $this->get($showUrl)
                ->assertOk()
                ->assertSee('Lập yêu cầu nội bộ');
        }

        $this->assertDatabaseCount('project_post_review_requests', 0);
    }

    public function test_valid_post_review_old_input_is_preserved_after_another_validation_error(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project();
        $result = $this->reviewResult($project);
        $minute = $this->minute($staff, [$result]);
        $showUrl = route('school-staff.projects.show', ['project' => $project, 'tab' => 'review']);

        $this->actingAs($staff)->from($showUrl)
            ->post(route('school-staff.projects.post-review-requests.store', $project),
                $this->requestData($minute, [
                    'instructions' => 'Nội dung đã nhập',
                    'due_at' => '2026-12-01T10:00',
                    'internal_note' => 'Ghi chú đã nhập',
                    'basis_review_result_id' => $result->id,
                ]))
            ->assertRedirect($showUrl)
            ->assertSessionHasErrors('basis_review_result_id');

        $this->get($showUrl)
            ->assertOk()
            ->assertSee('Nội dung đã nhập')
            ->assertSee('Ghi chú đã nhập')
            ->assertSee('value="2026-12-01T10:00"', false)
            ->assertSee('value="'.$minute->id.'" selected', false);
        $this->assertDatabaseCount('project_post_review_requests', 0);
    }

    public function test_internal_request_is_hidden_until_publication_then_notified_exactly_once(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $result = $this->reviewResult($this->project());
        $minute = $this->minute($staff, [$result]);
        $project = $result->project;
        $student = $project->principalStudent;
        $privateNote = 'GHI_CHU_NOI_BO_BI_MAT';
        $instructions = 'Hoàn thiện phần phương pháp nghiên cứu.';

        $this->actingAs($staff)->post(route('school-staff.projects.post-review-requests.store', $project),
            $this->requestData($minute, [
                'instructions' => $instructions,
                'internal_note' => $privateNote,
                'due_at' => '2026-12-01T10:00',
            ]))
            ->assertRedirect();

        $item = ProjectPostReviewRequest::firstOrFail();
        $this->assertSame(1, $item->round_number);
        $this->assertSame(1, $item->revision_number);
        $this->assertNull($item->supersedes_request_id);
        $this->assertNull($item->superseded_at);
        $this->assertSame($result->id, $item->basis_review_result_id);
        $this->assertSame($result->reviewed_document_id, $item->baseline_document_id);
        $this->assertSame($staff->id, $item->created_by_user_id);
        $this->assertSame('2026-12-01 10:00', $item->due_at->format('Y-m-d H:i'));
        $this->assertNull($item->published_at);
        $this->assertArrayNotHasKey('internal_note', $item->toArray());
        $this->assertDatabaseCount('notifications', 0);
        $this->get(route('school-staff.projects.show', $project))->assertOk()
            ->assertSee('Sinh viên chủ nhiệm sẽ nhìn thấy nội dung và nhận thông báo.')
            ->assertSee(route('school-staff.projects.post-review-requests.publish', [$project, $item]), false);
        $this->actingAs($student)->get(route('student.projects.show', $project))
            ->assertOk()->assertDontSee($instructions)->assertDontSee($privateNote)->assertDontSee($minute->stored_path);

        $this->actingAs($staff)->post(route('school-staff.projects.post-review-requests.publish', [$project, $item]))
            ->assertRedirect();
        $item->refresh();
        $this->assertNotNull($item->published_at);
        $this->assertSame($staff->id, $item->published_by_user_id);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $student->id,
            'type' => InAppNotificationType::PostReviewRequestPublished->value]);
        $notificationData = $student->notifications()->sole()->data;
        $this->assertStringNotContainsString($privateNote, json_encode($notificationData, JSON_THROW_ON_ERROR));
        $this->assertStringNotContainsString($minute->stored_path, json_encode($notificationData, JSON_THROW_ON_ERROR));
        $this->actingAs($student)->get(route('student.projects.show', $project))
            ->assertOk()->assertSee($instructions)->assertDontSee($privateNote)->assertDontSee($minute->stored_path);
        $this->get(route('notifications.index'))->assertOk()
            ->assertDontSee($privateNote)->assertDontSee($minute->stored_path);
        $this->get(route('school-staff.review-minutes.download', $minute))->assertForbidden();

        $this->actingAs($staff)->post(route('school-staff.projects.post-review-requests.publish', [$project, $item]))
            ->assertSessionHasErrors('post_review_request');
        $this->assertDatabaseCount('notifications', 1);
        $this->post(route('school-staff.projects.post-review-requests.store', $project), $this->requestData($minute))
            ->assertSessionHasErrors('post_review_request');
        $this->assertDatabaseCount('project_post_review_requests', 1);
    }

    public function test_correction_after_internal_request_blocks_publication_without_notification(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project();
        $first = $this->reviewResult($project);
        $minute = $this->minute($staff, [$first]);
        $this->post(route('school-staff.projects.post-review-requests.store', $project), $this->requestData($minute))
            ->assertRedirect();
        $request = ProjectPostReviewRequest::firstOrFail();

        $this->reviewResult($project, version: 2);
        $this->post(route('school-staff.projects.post-review-requests.publish', [$project, $request]))
            ->assertSessionHasErrors('post_review_request');
        $this->assertNull($request->fresh()->published_at);
        $this->assertDatabaseCount('notifications', 0);
        $this->get(route('school-staff.projects.show', $project))->assertOk()
            ->assertSee('Căn cứ hội đồng đã thay đổi hoặc không còn đủ điều kiện công bố.')
            ->assertDontSee(route('school-staff.projects.post-review-requests.publish', [$project, $request]), false);
    }

    public function test_staff_explicitly_replaces_stale_internal_request_in_the_same_round_and_publishes_only_the_new_one(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project();
        $firstResult = $this->reviewResult($project);
        $firstMinute = $this->minute($staff, [$firstResult]);
        $this->post(route('school-staff.projects.post-review-requests.store', $project),
            $this->requestData($firstMinute, ['instructions' => 'NOI_DUNG_CU_KHONG_CONG_BO', 'internal_note' => 'GHI_CHU_CU']))
            ->assertRedirect();
        $old = ProjectPostReviewRequest::firstOrFail();

        $newResult = $this->reviewResult($project, version: 2);
        $newMinute = $this->minute($staff, [$newResult]);
        $replaceUrl = route('school-staff.projects.post-review-requests.replace', [$project, $old]);
        $this->get(route('school-staff.projects.show', $project))->assertOk()
            ->assertSee('Tạo bản thay thế')->assertSee($replaceUrl, false)
            ->assertSee('onsubmit="return window.confirm(', false)
            ->assertSee('Bạn có chắc muốn tạo bản yêu cầu hoàn thiện thay thế? Bản cũ sẽ được giữ trong lịch sử, đánh dấu đã bị thay thế và bản mới vẫn thuộc cùng vòng hoàn thiện.');
        $this->assertNull($old->fresh()->superseded_at);
        $this->post(route('school-staff.projects.post-review-requests.store', $project),
            $this->requestData($newMinute))->assertSessionHasErrors('post_review_request');
        $this->post($replaceUrl, $this->requestData($newMinute, [
            'revision_number' => 99,
            'supersedes_request_id' => $old->id,
        ]))->assertSessionHasErrors(['revision_number', 'supersedes_request_id']);
        $this->assertNull($old->fresh()->superseded_at);
        $this->post($replaceUrl, $this->requestData($newMinute, ['instructions' => 'NOI_DUNG_MOI_DUOC_CONG_BO']))
            ->assertRedirect();

        $new = ProjectPostReviewRequest::query()->orderByDesc('id')->firstOrFail();
        $old->refresh();
        $this->assertDatabaseCount('project_post_review_requests', 2);
        $this->assertSame(1, $old->round_number);
        $this->assertSame(1, $old->revision_number);
        $this->assertSame($firstResult->id, $old->basis_review_result_id);
        $this->assertSame($firstResult->reviewed_document_id, $old->baseline_document_id);
        $this->assertSame($firstMinute->id, $old->project_review_minute_id);
        $this->assertSame('NOI_DUNG_CU_KHONG_CONG_BO', $old->instructions);
        $this->assertSame('GHI_CHU_CU', $old->internal_note);
        $this->assertNotNull($old->superseded_at);
        $this->assertSame($staff->id, $old->superseded_by_user_id);
        $this->assertNull($old->published_at);
        $this->assertSame(1, $new->round_number);
        $this->assertSame(2, $new->revision_number);
        $this->assertSame($old->id, $new->supersedes_request_id);
        $this->assertSame($newResult->id, $new->basis_review_result_id);
        $this->assertSame($newResult->reviewed_document_id, $new->baseline_document_id);
        $this->assertSame($newMinute->id, $new->project_review_minute_id);
        $this->assertNull($new->superseded_at);
        $this->assertDatabaseCount('notifications', 0);

        $this->actingAs($project->principalStudent)->get(route('student.projects.show', $project))
            ->assertOk()->assertDontSee('NOI_DUNG_CU_KHONG_CONG_BO')->assertDontSee('NOI_DUNG_MOI_DUOC_CONG_BO')
            ->assertDontSee('GHI_CHU_CU');
        $this->actingAs($staff)->get(route('school-staff.projects.show', $project))
            ->assertOk()->assertSee('Phiên bản yêu cầu 1')->assertSee('Phiên bản yêu cầu 2')
            ->assertSee('Đã bị thay thế');
        $this->post(route('school-staff.projects.post-review-requests.publish', [$project, $old]))
            ->assertSessionHasErrors('post_review_request');
        $this->post(route('school-staff.projects.post-review-requests.publish', [$project, $new]))
            ->assertRedirect();
        $this->assertDatabaseCount('notifications', 1);
        $this->post(route('school-staff.projects.post-review-requests.publish', [$project, $new]))
            ->assertSessionHasErrors('post_review_request');
        $this->assertDatabaseCount('notifications', 1);
        $this->actingAs($project->principalStudent)->get(route('student.projects.show', $project))
            ->assertOk()->assertSee('NOI_DUNG_MOI_DUOC_CONG_BO')->assertDontSee('NOI_DUNG_CU_KHONG_CONG_BO')
            ->assertDontSee('GHI_CHU_CU');
    }

    public function test_replacement_requires_a_newer_published_pass_and_preserves_original_publication(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project();
        $first = $this->reviewResult($project);
        $minute = $this->minute($staff, [$first]);
        $this->post(route('school-staff.projects.post-review-requests.store', $project), $this->requestData($minute))
            ->assertRedirect();
        $old = ProjectPostReviewRequest::firstOrFail();
        $replaceUrl = route('school-staff.projects.post-review-requests.replace', [$project, $old]);
        $this->post($replaceUrl, $this->requestData($minute))->assertSessionHasErrors('post_review_request');

        $unpublished = $this->reviewResult($project, published: false, version: 2);
        $this->post($replaceUrl, $this->requestData($minute))->assertSessionHasErrors('post_review_request');
        $this->assertNull($old->fresh()->superseded_at);
        $this->assertDatabaseCount('project_post_review_requests', 1);

        $failed = $this->reviewResult($project, ReviewOutcome::Failed, version: 3);
        $failedMinute = $this->minute($staff, [$failed]);
        $this->post($replaceUrl, $this->requestData($failedMinute))->assertSessionHasErrors('post_review_request');
        $this->assertNull($old->fresh()->superseded_at);
        $this->assertDatabaseCount('notifications', 0);

        $otherProject = $this->project();
        $this->post(route('school-staff.projects.post-review-requests.replace', [$otherProject, $old]),
            $this->requestData($failedMinute))->assertNotFound();
        foreach ([UserRole::Student, UserRole::Lecturer, UserRole::Admin] as $role) {
            $this->actingAs($this->user($role))->post($replaceUrl, $this->requestData($failedMinute))
                ->assertForbidden();
        }

        $this->actingAs($staff);
        $publishedProject = $this->project();
        $publishedResult = $this->reviewResult($publishedProject);
        $publishedMinute = $this->minute($staff, [$publishedResult]);
        $this->post(route('school-staff.projects.post-review-requests.store', $publishedProject),
            $this->requestData($publishedMinute))->assertRedirect();
        $publishedRequest = ProjectPostReviewRequest::query()->orderByDesc('id')->firstOrFail();
        $this->post(route('school-staff.projects.post-review-requests.publish', [$publishedProject, $publishedRequest]))
            ->assertRedirect();
        $nextResult = $this->reviewResult($publishedProject, version: 2);
        $nextMinute = $this->minute($staff, [$nextResult]);
        $this->post(route('school-staff.projects.post-review-requests.replace', [$publishedProject, $publishedRequest]),
            $this->requestData($publishedMinute))->assertSessionHasErrors('post_review_request');
        $this->post(route('school-staff.projects.post-review-requests.replace', [$publishedProject, $publishedRequest]),
            $this->requestData($nextMinute))->assertRedirect();
        $publishedRequest->refresh();
        $this->assertNotNull($publishedRequest->superseded_at);
        $this->assertNotNull($publishedRequest->published_at);
        $this->assertSame(1, $publishedRequest->replacement->round_number);
        $this->assertNull($publishedRequest->replacement->published_at);
    }

    public function test_replacement_failure_rolls_back_supersession_and_a_retry_can_succeed(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project();
        $first = $this->reviewResult($project);
        $firstMinute = $this->minute($staff, [$first]);
        $this->post(route('school-staff.projects.post-review-requests.store', $project),
            $this->requestData($firstMinute))->assertRedirect();
        $old = ProjectPostReviewRequest::firstOrFail();
        $second = $this->reviewResult($project, version: 2);
        $secondMinute = $this->minute($staff, [$second]);
        $url = route('school-staff.projects.post-review-requests.replace', [$project, $old]);

        ProjectPostReviewRequest::creating(fn () => throw new RuntimeException('Simulated replacement failure'));
        try {
            $this->withoutExceptionHandling()->post($url, $this->requestData($secondMinute));
            $this->fail('Expected replacement failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated replacement failure', $exception->getMessage());
        } finally {
            ProjectPostReviewRequest::flushEventListeners();
            $this->withExceptionHandling();
        }

        $this->assertNull($old->fresh()->superseded_at);
        $this->assertNull($old->fresh()->superseded_by_user_id);
        $this->assertDatabaseCount('project_post_review_requests', 1);
        $this->assertDatabaseCount('notifications', 0);

        $this->post($url, $this->requestData($secondMinute))->assertRedirect();
        $this->assertDatabaseCount('project_post_review_requests', 2);
        $this->post($url, $this->requestData($secondMinute))->assertSessionHasErrors('post_review_request');
        $this->assertDatabaseCount('project_post_review_requests', 2);
    }

    public function test_multiple_corrections_form_one_revision_chain_and_database_rejects_a_second_child(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $project = $this->project();
        $first = $this->reviewResult($project);
        $firstMinute = $this->minute($staff, [$first]);
        $this->post(route('school-staff.projects.post-review-requests.store', $project),
            $this->requestData($firstMinute))->assertRedirect();
        $request1 = ProjectPostReviewRequest::firstOrFail();

        $second = $this->reviewResult($project, version: 2);
        $secondMinute = $this->minute($staff, [$second]);
        $this->post(route('school-staff.projects.post-review-requests.replace', [$project, $request1]),
            $this->requestData($secondMinute))->assertRedirect();
        $request2 = ProjectPostReviewRequest::query()->orderByDesc('id')->firstOrFail();

        $third = $this->reviewResult($project, version: 3);
        $thirdMinute = $this->minute($staff, [$third]);
        $this->post(route('school-staff.projects.post-review-requests.replace', [$project, $request2]),
            $this->requestData($thirdMinute))->assertRedirect();
        $request3 = ProjectPostReviewRequest::query()->orderByDesc('id')->firstOrFail();
        $this->assertSame([1, 2, 3], ProjectPostReviewRequest::query()->where('project_id', $project->id)
            ->orderBy('revision_number')->pluck('revision_number')->all());
        $this->assertSame([1], ProjectPostReviewRequest::query()->where('project_id', $project->id)
            ->whereNull('superseded_at')->pluck('round_number')->all());
        $this->assertSame($request1->id, $request2->supersedes_request_id);
        $this->assertSame($request2->id, $request3->supersedes_request_id);

        $migration = require database_path('migrations/2026_11_12_000007_add_revisions_to_project_post_review_requests_table.php');
        try {
            $migration->down();
            $this->fail('Expected rollback to reject revision history.');
        } catch (RuntimeException $exception) {
            $this->assertTrue(Schema::hasColumn('project_post_review_requests', 'revision_number'));
        }

        $fork = $request3->replicate();
        $fork->revision_number = 4;
        $fork->supersedes_request_id = $request1->id;
        try {
            $fork->save();
            $this->fail('Expected unique supersedes_request_id constraint.');
        } catch (QueryException $exception) {
            $this->assertDatabaseCount('project_post_review_requests', 3);
        }
    }

    public function test_notification_failure_rolls_back_publication_and_allows_safe_retry(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $result = $this->reviewResult($this->project());
        $minute = $this->minute($staff, [$result]);
        $project = $result->project;
        $this->post(route('school-staff.projects.post-review-requests.store', $project), $this->requestData($minute))
            ->assertRedirect();
        $item = ProjectPostReviewRequest::firstOrFail();
        $publishUrl = route('school-staff.projects.post-review-requests.publish', [$project, $item]);

        DatabaseNotification::creating(fn () => throw new RuntimeException('Simulated notification failure'));
        try {
            $this->withoutExceptionHandling()->post($publishUrl);
            $this->fail('Expected notification failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated notification failure', $exception->getMessage());
        } finally {
            DatabaseNotification::flushEventListeners();
            $this->withExceptionHandling();
        }

        $this->assertNull($item->fresh()->published_at);
        $this->assertNull($item->published_by_user_id);
        $this->assertDatabaseCount('notifications', 0);

        $this->post($publishUrl)->assertRedirect();
        $item->refresh();
        $this->assertNotNull($item->published_at);
        $this->assertSame($staff->id, $item->published_by_user_id);
        $this->assertDatabaseCount('notifications', 1);
        $this->post($publishUrl)->assertSessionHasErrors('post_review_request');
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_cannot_publish_request_through_a_different_project_or_spoof_publisher(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $result = $this->reviewResult($this->project());
        $minute = $this->minute($staff, [$result]);
        $this->post(route('school-staff.projects.post-review-requests.store', $result->project), $this->requestData($minute))
            ->assertRedirect();
        $request = ProjectPostReviewRequest::firstOrFail();
        $other = $this->project();

        $this->post(route('school-staff.projects.post-review-requests.publish', [$other, $request]))
            ->assertNotFound();
        $this->post(route('school-staff.projects.post-review-requests.publish', [$result->project, $request]), [
            'published_by_user_id' => $other->principal_student_id,
        ])->assertSessionHasErrors('published_by_user_id');
        $this->assertNull($request->fresh()->published_at);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_other_roles_cannot_create_or_publish_post_review_requests(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        $result = $this->reviewResult($this->project());
        $minute = $this->minute($staff, [$result]);
        $url = route('school-staff.projects.post-review-requests.store', $result->project);
        auth()->logout();
        $this->post($url, $this->requestData($minute))->assertRedirect(route('login'));
        foreach ([UserRole::Student, UserRole::Lecturer, UserRole::Admin] as $role) {
            $this->actingAs($this->user($role))->post($url, $this->requestData($minute))->assertForbidden();
        }
        $this->assertDatabaseCount('project_post_review_requests', 0);

        $this->actingAs($staff)->post($url, $this->requestData($minute))->assertRedirect();
        $item = ProjectPostReviewRequest::firstOrFail();
        $publishUrl = route('school-staff.projects.post-review-requests.publish', [$result->project, $item]);
        foreach ([UserRole::Student, UserRole::Lecturer, UserRole::Admin] as $role) {
            $this->actingAs($this->user($role))->post($publishUrl)->assertForbidden();
        }
        $this->assertNull($item->fresh()->published_at);
        $this->assertDatabaseCount('notifications', 0);
    }

    private function user(UserRole $role): User
    {
        return User::factory()->create(['role' => $role, 'approved_at' => $role === UserRole::Lecturer ? now() : null]);
    }

    private function project(): Project
    {
        return Project::create([
            'principal_student_id' => $this->user(UserRole::Student)->id,
            'supervisor_lecturer_id' => $this->user(UserRole::Lecturer)->id,
            'title' => 'Đề tài kiểm thử '.uniqid(),
            'status' => ProjectStatus::Received,
            'submitted_at' => now(),
        ]);
    }

    private function reviewResult(Project $project, ReviewOutcome $outcome = ReviewOutcome::Passed,
        bool $published = true, bool $document = true, int $version = 1): ProjectReviewResult
    {
        $file = $document ? $this->document($project) : null;
        $result = $project->reviewResults()->create([
            'version_number' => $version,
            'reviewed_on' => today(),
            'outcome' => $outcome,
            'conclusion' => 'Kết luận kiểm thử',
            'source_reference' => 'Nguồn kiểm thử',
            'reviewed_document_id' => $file?->id,
            'recorded_by_user_id' => $this->user(UserRole::SchoolStaff)->id,
            'recorded_at' => now(),
        ]);
        if ($published) {
            $result->publication()->create([
                'published_by_user_id' => $this->user(UserRole::SchoolStaff)->id,
                'published_at' => now(),
            ]);
        }

        return $result;
    }

    private function document(Project $project): ProjectDocument
    {
        return $project->documents()->create([
            'uploaded_by_user_id' => $project->principal_student_id,
            'original_name' => 'thuyet-minh.pdf',
            'stored_path' => 'projects/'.$project->id.'/original-'.($project->documents()->count() + 1).'.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 100,
            'version_number' => $project->documents()->count() + 1,
        ]);
    }

    private function minute(User $staff, array $results): ProjectReviewMinute
    {
        $this->actingAs($staff)->post(route('school-staff.review-minutes.store'), $this->minuteData($results))
            ->assertRedirect();

        return ProjectReviewMinute::query()->latest('id')->firstOrFail();
    }

    private function minuteData(array $results): array
    {
        return [
            'reference_code' => 'BB-TEST',
            'review_result_ids' => array_map(fn ($result) => $result instanceof ProjectReviewResult ? $result->id : $result, $results),
            'minute_file' => UploadedFile::fake()->create('bien-ban.pdf', 100, 'application/pdf'),
        ];
    }

    private function requestData(ProjectReviewMinute $minute, array $overrides = []): array
    {
        return array_replace([
            'project_review_minute_id' => $minute->id,
            'instructions' => 'Hoàn thiện nội dung thuyết minh.',
        ], $overrides);
    }
}
