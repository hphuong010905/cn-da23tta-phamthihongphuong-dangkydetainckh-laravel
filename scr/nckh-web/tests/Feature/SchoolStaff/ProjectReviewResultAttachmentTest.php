<?php

namespace Tests\Feature\SchoolStaff;

use App\Actions\Projects\AddReviewResultAttachments;
use App\Enums\ProjectStatus;
use App\Enums\ReviewOutcome;
use App\Enums\ReviewResultAttachmentStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectReviewResult;
use App\Models\ProjectReviewResultAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ProjectReviewResultAttachmentTest extends TestCase
{
    use RefreshDatabase;

    private int $userSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_staff_uploads_multiple_pdf_and_docx_files_to_the_correct_version_on_private_disk(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);

        $this->actingAs($staff)->post($this->uploadUrl($project, $result), [
            'attachments' => [
                ['type' => 'bm8', 'file' => $this->pdf('danh-gia.pdf')],
                ['type' => 'bm9', 'file' => $this->docx('nhan-xet.docx')],
            ],
        ])->assertRedirect(route('school-staff.projects.show', $project));

        $this->assertDatabaseCount('project_review_result_attachments', 2);
        $files = $result->attachments()->get();
        $this->assertSame(['bm8', 'bm9'], $files->pluck('type')->map->value->all());
        foreach ($files as $file) {
            $this->assertSame(ReviewResultAttachmentStatus::Active, $file->status);
            $this->assertSame($files->first()->upload_batch_id, $file->upload_batch_id);
            $this->assertNull($file->deletion_requested_at);
            $this->assertSame($result->id, $file->project_review_result_id);
            $this->assertSame($staff->id, $file->uploaded_by_user_id);
            $this->assertStringStartsWith('review-result-attachments/'.$result->id.'/', $file->stored_path);
            Storage::disk('local')->assertExists($file->stored_path);
            $this->assertStringNotContainsString('/public/', $file->stored_path);
            $this->assertArrayNotHasKey('stored_path', $file->toArray());
        }

        $html = $this->get(route('school-staff.projects.show', ['project' => $project, 'tab' => 'review']))
            ->assertOk()->assertSee('danh-gia.pdf')->assertSee('nhan-xet.docx')
            ->assertSee('BM8 · Phiếu đánh giá')->assertSee('BM9 · Phiếu nhận xét')
            ->assertSee('100.0 KiB')->assertSee($files->first()->uploaded_at->format('d/m/Y H:i'))
            ->getContent();
        foreach ($files as $file) {
            $this->assertStringNotContainsString($file->stored_path, $html);
        }
        $this->get($this->downloadUrl($project, $result, $files->first()))
            ->assertOk()->assertDownload('danh-gia.pdf');
    }

    public function test_pending_intents_exist_before_files_are_written_and_activation_requires_files(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $created = 0;
        $activated = 0;
        ProjectReviewResultAttachment::created(function ($item) use (&$created): void {
            $created++;
            $this->assertSame(ReviewResultAttachmentStatus::PendingUpload, $item->status);
            Storage::disk('local')->assertMissing($item->stored_path);
        });
        ProjectReviewResultAttachment::updating(function ($item) use (&$activated): void {
            if ($item->status === ReviewResultAttachmentStatus::Active) {
                $activated++;
                Storage::disk('local')->assertExists($item->stored_path);
            }
        });

        try {
            $this->actingAs($staff)->post($this->uploadUrl($project, $result), [
                'attachments' => [
                    ['type' => 'bm8', 'file' => $this->pdf('one.pdf')],
                    ['type' => 'bm9', 'file' => $this->pdf('two.pdf')],
                ],
            ])->assertRedirect();
        } finally {
            ProjectReviewResultAttachment::flushEventListeners();
        }

        $this->assertSame(2, $created);
        $this->assertSame(2, $activated);
        $this->assertSame(2, $result->attachments()->count());
    }

    public function test_failure_while_creating_intents_never_writes_a_file(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        ProjectReviewResultAttachment::creating(fn () => throw new RuntimeException('Simulated intent failure'));

        try {
            $this->actingAs($staff)->withoutExceptionHandling()->post($this->uploadUrl($project, $result), [
                'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
            ]);
            $this->fail('Expected intent failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated intent failure', $exception->getMessage());
        } finally {
            ProjectReviewResultAttachment::flushEventListeners();
        }

        $this->assertDatabaseCount('project_review_result_attachments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_async_upload_returns_json_errors_and_success_without_a_page_redirect(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $this->actingAs($staff)->get(route('school-staff.projects.show', $project))
            ->assertOk()->assertSee('data-review-attachment-upload', false)
            ->assertSee('data-attachment-rows', false);

        $invalid = $this->withHeaders(['Accept' => 'application/json'])
            ->post($this->uploadUrl($project, $result), [
                'attachments' => [['type' => 'bm8', 'file' => UploadedFile::fake()->create('wrong.txt', 1, 'text/plain')]],
            ])->assertStatus(422)->assertJsonValidationErrors('attachments.0.file');
        $this->assertSame('Tệp chứng cứ phải là PDF hoặc DOCX.', $invalid->json('errors')['attachments.0.file'][0]);
        $this->assertDatabaseCount('project_review_result_attachments', 0);

        $this->withHeaders(['Accept' => 'application/json'])
            ->post($this->uploadUrl($project, $result), [
                'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
            ])->assertCreated()->assertJsonPath('message', 'Đã lưu tệp chứng cứ nội bộ.');
        $this->assertDatabaseCount('project_review_result_attachments', 1);
        $this->assertSame('Kết luận công khai', $result->fresh()->conclusion);
    }

    public function test_invalid_file_type_extension_size_and_upload_count_are_rejected(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $this->actingAs($staff);
        foreach ([
            ['type' => 'bm8', 'file' => UploadedFile::fake()->create('wrong.pdf', 1, 'text/plain')],
            ['type' => 'bm8', 'file' => UploadedFile::fake()->create('wrong.txt', 1, 'application/pdf')],
            ['type' => 'bm8', 'file' => UploadedFile::fake()->create('large.pdf', 10241, 'application/pdf')],
            ['type' => 'bm10', 'file' => $this->pdf()],
        ] as $attachment) {
            $this->post($this->uploadUrl($project, $result), ['attachments' => [$attachment]])
                ->assertSessionHasErrors();
        }
        $tooMany = array_fill(0, 11, ['type' => 'bm8', 'file' => null]);
        $this->post($this->uploadUrl($project, $result), ['attachments' => $tooMany])
            ->assertSessionHasErrors('attachments');
        $this->post($this->uploadUrl($project, $result), [
            'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
            'stored_path' => 'public/forged.pdf',
        ])->assertSessionHasErrors('stored_path');
        $this->post($this->uploadUrl($project, $result), [
            'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
            'status' => ReviewResultAttachmentStatus::Active->value,
        ])->assertSessionHasErrors('status');
        $this->assertDatabaseCount('project_review_result_attachments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_upload_failure_rolls_back_rows_and_cleans_all_written_files(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $activated = 0;
        ProjectReviewResultAttachment::updating(function ($item) use (&$activated): void {
            if ($item->status === ReviewResultAttachmentStatus::Active && ++$activated === 2) {
                throw new RuntimeException('Simulated attachment DB failure');
            }
        });

        try {
            $this->actingAs($staff)->withoutExceptionHandling()->post($this->uploadUrl($project, $result), [
                'attachments' => [
                    ['type' => 'bm8', 'file' => $this->pdf('one.pdf')],
                    ['type' => 'bm9', 'file' => $this->pdf('two.pdf')],
                ],
            ]);
            $this->fail('Expected DB failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated attachment DB failure', $exception->getMessage());
        } finally {
            ProjectReviewResultAttachment::flushEventListeners();
        }
        $this->assertDatabaseCount('project_review_result_attachments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_store_failure_does_not_create_an_attachment_row(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $manager = Storage::getFacadeRoot();
        $disk = Storage::disk('local');
        $failingDisk = Mockery::mock($disk)->makePartial();
        $failingDisk->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('local')->andReturn($failingDisk);

        try {
            $this->actingAs($staff)->withoutExceptionHandling()->post($this->uploadUrl($project, $result), [
                'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
            ]);
            $this->fail('Expected storage failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Không thể lưu tệp chứng cứ.', $exception->getMessage());
        } finally {
            Storage::swap($manager);
        }

        $this->assertDatabaseCount('project_review_result_attachments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_storage_exception_does_not_activate_an_attachment(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $manager = Storage::getFacadeRoot();
        $disk = Storage::disk('local');
        $failingDisk = Mockery::mock($disk)->makePartial();
        $failingDisk->shouldReceive('putFileAs')->once()->andThrow(new RuntimeException('Simulated storage exception'));
        Storage::shouldReceive('disk')->with('local')->andReturn($failingDisk);

        try {
            $this->actingAs($staff)->withoutExceptionHandling()->post($this->uploadUrl($project, $result), [
                'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
            ]);
            $this->fail('Expected storage exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated storage exception', $exception->getMessage());
        } finally {
            Storage::swap($manager);
        }

        $this->assertSame(0, $result->attachments()->count());
        $this->assertDatabaseCount('project_review_result_attachments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_reported_storage_path_without_a_written_file_is_never_activated(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $manager = Storage::getFacadeRoot();
        $disk = Storage::disk('local');
        $failingDisk = Mockery::mock($disk)->makePartial();
        $failingDisk->shouldReceive('putFileAs')->once()->andReturnUsing(
            fn ($path, $file, $name) => $path.'/'.$name
        );
        Storage::shouldReceive('disk')->with('local')->andReturn($failingDisk);

        try {
            $this->actingAs($staff)->withoutExceptionHandling()->post($this->uploadUrl($project, $result), [
                'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
            ]);
            $this->fail('Expected missing file failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Không thể lưu tệp chứng cứ.', $exception->getMessage());
        } finally {
            Storage::swap($manager);
        }

        $this->assertSame(0, $result->attachments()->count());
        $this->assertDatabaseCount('project_review_result_attachments', 0);
    }

    public function test_failed_upload_cleanup_retains_a_pending_row_for_retry(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        ProjectReviewResultAttachment::updating(function ($item): void {
            if ($item->status === ReviewResultAttachmentStatus::Active) {
                throw new RuntimeException('Simulated DB failure');
            }
        });
        $manager = Storage::getFacadeRoot();
        $disk = Storage::disk('local');
        $failingDisk = Mockery::mock($disk)->makePartial();
        $failingDisk->shouldReceive('delete')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('local')->andReturn($failingDisk);
        Log::spy();

        try {
            $this->actingAs($staff)->withoutExceptionHandling()->post($this->uploadUrl($project, $result), [
                'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
            ]);
            $this->fail('Expected DB failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated DB failure', $exception->getMessage());
        } finally {
            Storage::swap($manager);
            ProjectReviewResultAttachment::flushEventListeners();
        }

        $this->assertDatabaseCount('project_review_result_attachments', 1);
        $pending = ProjectReviewResultAttachment::sole();
        $this->assertSame(ReviewResultAttachmentStatus::PendingUpload, $pending->status);
        Log::shouldHaveReceived('critical')->once();
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->artisan('review-results:cleanup-pending-attachments')->assertExitCode(0);
        $this->assertDatabaseCount('project_review_result_attachments', 0);
    }

    public function test_failed_multi_file_activation_keeps_every_file_traceable_until_cleanup(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $activated = 0;
        ProjectReviewResultAttachment::updating(function ($item) use (&$activated): void {
            if ($item->status === ReviewResultAttachmentStatus::Active && ++$activated === 2) {
                throw new RuntimeException('Simulated second activation failure');
            }
        });
        $manager = Storage::getFacadeRoot();
        $disk = Storage::disk('local');
        $failingDisk = Mockery::mock($disk)->makePartial();
        $failingDisk->shouldReceive('delete')->twice()->andReturn(false);
        Storage::shouldReceive('disk')->with('local')->andReturn($failingDisk);
        Log::spy();

        try {
            $this->actingAs($staff)->withoutExceptionHandling()->post($this->uploadUrl($project, $result), [
                'attachments' => [
                    ['type' => 'bm8', 'file' => $this->pdf('first.pdf')],
                    ['type' => 'bm9', 'file' => $this->pdf('second.pdf')],
                ],
            ]);
            $this->fail('Expected activation failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated second activation failure', $exception->getMessage());
        } finally {
            Storage::swap($manager);
            ProjectReviewResultAttachment::flushEventListeners();
        }

        $this->assertSame(0, $result->attachments()->count());
        $this->assertDatabaseCount('project_review_result_attachments', 2);
        $pending = ProjectReviewResultAttachment::query()->get();
        $this->assertSame(1, $pending->pluck('upload_batch_id')->unique()->count());
        foreach ($pending as $item) {
            $this->assertSame(ReviewResultAttachmentStatus::PendingUpload, $item->status);
            Storage::disk('local')->assertExists($item->stored_path);
        }
        Log::shouldHaveReceived('critical')->twice();
        $this->artisan('review-results:cleanup-pending-attachments')->assertExitCode(0);
        $this->assertDatabaseCount('project_review_result_attachments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_published_and_stale_versions_cannot_receive_new_files_but_old_evidence_remains(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $first] = $this->projectWithResult($staff);
        $this->actingAs($staff)->post($this->uploadUrl($project, $first), [
            'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
        ])->assertRedirect();
        $original = ProjectReviewResultAttachment::sole();
        $first->publication()->create(['published_by_user_id' => $staff->id, 'published_at' => now()]);

        $this->post($this->uploadUrl($project, $first), [
            'attachments' => [['type' => 'bm9', 'file' => $this->pdf()]],
        ])->assertSessionHasErrors('attachments');
        $second = $this->createResult($project, $staff, 2);
        $this->post($this->uploadUrl($project, $first), [
            'attachments' => [['type' => 'bm9', 'file' => $this->pdf()]],
        ])->assertSessionHasErrors('attachments');
        $this->post($this->uploadUrl($project, $second), [
            'attachments' => [['type' => 'other', 'file' => $this->pdf('new.pdf')]],
        ])->assertSessionHasErrors('attachments');

        $legacy = $this->pendingUpload($staff, $second);
        Storage::disk('local')->put($legacy->stored_path, 'legacy evidence');
        $this->artisan('review-results:cleanup-pending-attachments')->assertExitCode(1);
        Storage::disk('local')->assertExists($legacy->stored_path);
        $this->assertSame(ReviewResultAttachmentStatus::PendingUpload, $legacy->refresh()->status);
        $this->assertSame($first->id, $original->fresh()->project_review_result_id);
        Storage::disk('local')->assertExists($original->stored_path);
        $this->assertSame(1, $first->attachments()->count());
        $this->assertSame(0, $second->attachments()->count());
        $this->get(route('school-staff.projects.show', ['project' => $project, 'tab' => 'history']))
            ->assertOk()->assertSee('Chứng cứ phiên bản 1')->assertSee('Chứng cứ phiên bản 2');
    }

    public function test_download_requires_staff_and_matching_project_result_and_attachment(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $this->actingAs($staff)->post($this->uploadUrl($project, $result), [
            'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
        ])->assertRedirect();
        $attachment = ProjectReviewResultAttachment::sole();
        [$otherProject, $otherResult] = $this->projectWithResult($staff);
        $this->get($this->downloadUrl($otherProject, $result, $attachment))->assertNotFound();
        $this->get($this->downloadUrl($project, $otherResult, $attachment))->assertNotFound();
        $this->delete($this->deleteUrl($otherProject, $result, $attachment))->assertNotFound();
        $this->post($this->uploadUrl($otherProject, $result), [
            'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
        ])->assertNotFound();

        foreach ([UserRole::Student, UserRole::Lecturer, UserRole::Admin] as $role) {
            $this->actingAs($this->user($role))
                ->get($this->downloadUrl($project, $result, $attachment))->assertForbidden();
            $this->post($this->uploadUrl($project, $result), [
                'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
            ])->assertForbidden();
            $this->delete($this->deleteUrl($project, $result, $attachment))->assertForbidden();
        }
        $this->actingAs($project->principalStudent)
            ->get(route('student.projects.show', $project))
            ->assertOk()->assertDontSee('danh-gia.pdf')->assertDontSee($attachment->stored_path);
    }

    public function test_staff_can_delete_only_an_unpublished_latest_attachment(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $this->actingAs($staff)->post($this->uploadUrl($project, $result), [
            'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
        ])->assertRedirect();
        $attachment = ProjectReviewResultAttachment::sole();
        $path = $attachment->stored_path;
        $this->delete($this->deleteUrl($project, $result, $attachment))->assertRedirect();
        $this->assertDatabaseCount('project_review_result_attachments', 0);
        Storage::disk('local')->assertMissing($path);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_published_attachment_cannot_be_deleted_or_changed(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $this->actingAs($staff)->post($this->uploadUrl($project, $result), [
            'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
        ])->assertRedirect();
        $attachment = ProjectReviewResultAttachment::sole();
        $result->publication()->create(['published_by_user_id' => $staff->id, 'published_at' => now()]);
        $this->delete($this->deleteUrl($project, $result, $attachment))
            ->assertSessionHasErrors('attachments');
        $this->assertDatabaseCount('project_review_result_attachments', 1);
        Storage::disk('local')->assertExists($attachment->stored_path);
        $this->get(route('school-staff.projects.show', ['project' => $project, 'tab' => 'review']))
            ->assertOk()->assertDontSee('Xóa tệp nháp');
    }

    public function test_delete_validation_error_returns_to_the_review_tab_with_a_visible_message(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $detailUrl = route('school-staff.projects.show', $project);
        $this->actingAs($staff)->post($this->uploadUrl($project, $result), [
            'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
        ])->assertRedirect();
        $attachment = ProjectReviewResultAttachment::sole();

        $this->createResult($project, $staff, 2);

        $this->from($detailUrl)->followingRedirects()
            ->delete($this->deleteUrl($project, $result, $attachment), ['ui_form' => 'result-attachments'])
            ->assertOk()
            ->assertSee('id="tab-review" aria-label="Thẩm định hồ sơ" class="space-y-5"', false)
            ->assertSee('Chỉ có thể xóa chứng cứ của bản kết quả hiện hành chưa công bố.');
        Storage::disk('local')->assertExists($attachment->stored_path);
        $this->assertSame(ReviewResultAttachmentStatus::Active, $attachment->fresh()->status);
    }

    public function test_db_failure_before_pending_commit_keeps_active_row_and_file(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $this->actingAs($staff)->post($this->uploadUrl($project, $result), [
            'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
        ])->assertRedirect();
        $attachment = ProjectReviewResultAttachment::sole();
        ProjectReviewResultAttachment::updating(fn () => throw new RuntimeException('Simulated pending failure'));

        try {
            $this->withoutExceptionHandling()->delete($this->deleteUrl($project, $result, $attachment));
            $this->fail('Expected pending failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated pending failure', $exception->getMessage());
        } finally {
            ProjectReviewResultAttachment::flushEventListeners();
        }
        $this->assertDatabaseCount('project_review_result_attachments', 1);
        $this->assertNull($attachment->fresh()->deletion_requested_at);
        Storage::disk('local')->assertExists($attachment->stored_path);
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_pending_marker_survives_interruption_and_manual_command_finishes_deletion(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $this->actingAs($staff)->post($this->uploadUrl($project, $result), [
            'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
        ])->assertRedirect();
        $attachment = ProjectReviewResultAttachment::sole();
        $attachment->deletion_requested_at = now();
        $attachment->status = ReviewResultAttachmentStatus::PendingDeletion;
        $attachment->save();

        $this->assertSame(0, $result->attachments()->count());
        Storage::disk('local')->assertExists($attachment->stored_path);
        $this->get($this->downloadUrl($project, $result, $attachment))->assertNotFound();
        $this->get(route('school-staff.projects.show', $project))
            ->assertOk()->assertDontSee('danh-gia.pdf')->assertSee('tệp đang chờ hoàn tất hoặc dọn');

        $this->artisan('review-results:cleanup-pending-attachments')->assertExitCode(0);
        $this->assertDatabaseCount('project_review_result_attachments', 0);
        Storage::disk('local')->assertMissing($attachment->stored_path);
        $this->artisan('review-results:cleanup-pending-attachments')->assertExitCode(0);
    }

    public function test_deleted_file_with_pending_row_is_reconciled_after_db_delete_failure(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $this->actingAs($staff)->post($this->uploadUrl($project, $result), [
            'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
        ])->assertRedirect();
        $attachment = ProjectReviewResultAttachment::sole();
        ProjectReviewResultAttachment::deleting(fn () => throw new RuntimeException('Simulated DB delete failure'));

        $this->delete($this->deleteUrl($project, $result, $attachment))->assertRedirect();
        $this->assertNotNull($attachment->fresh()->deletion_requested_at);
        $this->assertSame(0, $result->attachments()->count());
        Storage::disk('local')->assertMissing($attachment->stored_path);
        ProjectReviewResultAttachment::flushEventListeners();

        $this->artisan('review-results:cleanup-pending-attachments')->assertExitCode(0);
        $this->assertDatabaseCount('project_review_result_attachments', 0);
    }

    public function test_repeated_delete_request_and_published_result_are_safe(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $this->actingAs($staff)->post($this->uploadUrl($project, $result), [
            'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
        ])->assertRedirect();
        $attachment = ProjectReviewResultAttachment::sole();
        $this->delete($this->deleteUrl($project, $result, $attachment))->assertRedirect();
        $this->delete($this->deleteUrl($project, $result, $attachment))->assertNotFound();
        $this->assertDatabaseCount('project_review_result_attachments', 0);
        $this->artisan('review-results:cleanup-pending-attachments')->assertExitCode(0);
    }

    public function test_storage_delete_false_or_exception_keeps_pending_for_repeated_retry(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $this->actingAs($staff)->post($this->uploadUrl($project, $result), [
            'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
        ])->assertRedirect();
        $attachment = ProjectReviewResultAttachment::sole();
        $manager = Storage::getFacadeRoot();
        $disk = Storage::disk('local');
        $failingDisk = Mockery::mock($disk)->makePartial();
        $attempts = 0;
        $failingDisk->shouldReceive('delete')->andReturnUsing(function () use (&$attempts): bool {
            if (++$attempts === 3) {
                throw new RuntimeException('Simulated storage outage');
            }

            return false;
        });
        Storage::shouldReceive('disk')->with('local')->andReturn($failingDisk);

        try {
            $this->delete($this->deleteUrl($project, $result, $attachment))->assertRedirect();
            $this->delete($this->deleteUrl($project, $result, $attachment))->assertRedirect();
            $this->artisan('review-results:cleanup-pending-attachments')->assertExitCode(1);
        } finally {
            Storage::swap($manager);
        }

        $this->assertNotNull($attachment->fresh()->deletion_requested_at);
        $this->assertSame(0, $result->attachments()->count());
        Storage::disk('local')->assertExists($attachment->stored_path);
        $this->artisan('review-results:cleanup-pending-attachments')->assertExitCode(0);
        $this->assertDatabaseCount('project_review_result_attachments', 0);
        Storage::disk('local')->assertMissing($attachment->stored_path);
    }

    public function test_pending_attachment_blocks_publication_and_cleanup_never_deletes_published_file(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $this->actingAs($staff)->post($this->uploadUrl($project, $result), [
            'attachments' => [['type' => 'bm8', 'file' => $this->pdf()]],
        ])->assertRedirect();
        $attachment = ProjectReviewResultAttachment::sole();
        $attachment->deletion_requested_at = now();
        $attachment->status = ReviewResultAttachmentStatus::PendingDeletion;
        $attachment->save();
        $this->post(route('school-staff.projects.review-results.publish', [$project, $result]), [
            'expected_version' => 1,
            'confirm_publication' => 1,
        ])->assertSessionHasErrors('review_result');
        $this->assertDatabaseCount('project_review_result_publications', 0);

        // Simulate an inconsistent legacy/external write: reconciliation must leave it untouched.
        $result->publication()->create(['published_by_user_id' => $staff->id, 'published_at' => now()]);
        $this->artisan('review-results:cleanup-pending-attachments')->assertExitCode(1);
        Storage::disk('local')->assertExists($attachment->stored_path);
        $this->assertDatabaseCount('project_review_result_attachments', 1);
    }

    public function test_interrupted_upload_before_and_after_file_write_can_be_reconciled(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $this->actingAs($staff);
        $beforeWrite = $this->pendingUpload($staff, $result);
        $afterWrite = $this->pendingUpload($staff, $result);
        Storage::disk('local')->put($afterWrite->stored_path, 'private evidence');

        $this->assertSame(0, $result->attachments()->count());
        $this->get($this->downloadUrl($project, $result, $afterWrite))->assertNotFound();
        $this->get(route('school-staff.projects.show', $project))
            ->assertOk()->assertDontSee($afterWrite->original_name)->assertSee('2 tệp đang chờ');
        $this->post(route('school-staff.projects.review-results.publish', [$project, $result]), [
            'expected_version' => 1,
            'confirm_publication' => 1,
        ])->assertSessionHasErrors('review_result');
        $this->delete($this->deleteUrl($project, $result, $afterWrite))
            ->assertSessionHasErrors('attachments');

        $this->artisan('review-results:cleanup-pending-attachments')->assertExitCode(0);
        $this->assertDatabaseCount('project_review_result_attachments', 0);
        Storage::disk('local')->assertMissing($afterWrite->stored_path);
        $this->artisan('review-results:cleanup-pending-attachments')->assertExitCode(0);
        $this->assertNull($beforeWrite->fresh());
    }

    public function test_upload_cannot_activate_after_cleanup_has_removed_its_intent(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $pending = $this->pendingUpload($staff, $result);
        $this->artisan('review-results:cleanup-pending-attachments')->assertExitCode(0);

        try {
            $this->app->make(AddReviewResultAttachments::class)->completePendingBatch(
                $staff, $project, $result,
                [['type' => 'bm8', 'file' => $this->pdf()]],
                $pending->upload_batch_id, [$pending->getKey()],
            );
            $this->fail('Expected stale intent rejection.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('attachments', $exception->errors());
        }

        $this->assertDatabaseCount('project_review_result_attachments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_upload_cleanup_db_failure_retains_pending_even_after_file_is_deleted(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [, $result] = $this->projectWithResult($staff);
        $pending = $this->pendingUpload($staff, $result);
        Storage::disk('local')->put($pending->stored_path, 'private evidence');
        ProjectReviewResultAttachment::deleting(fn () => throw new RuntimeException('Simulated delete failure'));

        try {
            $this->artisan('review-results:cleanup-pending-attachments')->assertExitCode(1);
        } finally {
            ProjectReviewResultAttachment::flushEventListeners();
        }

        $this->assertSame(ReviewResultAttachmentStatus::PendingUpload, $pending->fresh()->status);
        Storage::disk('local')->assertMissing($pending->stored_path);
        $this->artisan('review-results:cleanup-pending-attachments')->assertExitCode(0);
        $this->assertNull($pending->fresh());
    }

    public function test_pending_upload_cleanup_does_not_delete_an_active_file_of_another_result(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [$project, $result] = $this->projectWithResult($staff);
        $this->actingAs($staff)->post($this->uploadUrl($project, $result), [
            'attachments' => [['type' => 'bm8', 'file' => $this->pdf('active.pdf')]],
        ])->assertRedirect();
        $active = ProjectReviewResultAttachment::sole();
        [, $otherResult] = $this->projectWithResult($staff);
        $other = $this->pendingUpload($staff, $otherResult);
        Storage::disk('local')->put($other->stored_path, 'other result');

        $this->artisan('review-results:cleanup-pending-attachments')->assertExitCode(0);
        $this->assertSame(ReviewResultAttachmentStatus::Active, $active->fresh()->status);
        Storage::disk('local')->assertExists($active->stored_path);
        Storage::disk('local')->assertMissing($other->stored_path);
        $this->assertSame(1, $result->attachments()->count());
    }

    public function test_upload_cleanup_refuses_an_inconsistent_pending_record_of_a_published_result(): void
    {
        $staff = $this->user(UserRole::SchoolStaff);
        [, $result] = $this->projectWithResult($staff);
        $pending = $this->pendingUpload($staff, $result);
        Storage::disk('local')->put($pending->stored_path, 'private evidence');
        $result->publication()->create(['published_by_user_id' => $staff->id, 'published_at' => now()]);

        $this->artisan('review-results:cleanup-pending-attachments')->assertExitCode(1);
        $this->assertSame(ReviewResultAttachmentStatus::PendingUpload, $pending->fresh()->status);
        Storage::disk('local')->assertExists($pending->stored_path);
    }

    private function pendingUpload(User $staff, ProjectReviewResult $result): ProjectReviewResultAttachment
    {
        return ProjectReviewResultAttachment::query()->create([
            'project_review_result_id' => $result->getKey(),
            'upload_batch_id' => (string) Str::uuid(),
            'status' => ReviewResultAttachmentStatus::PendingUpload,
            'type' => 'bm8',
            'original_name' => 'pending-'.Str::uuid().'.pdf',
            'stored_path' => 'review-result-attachments/'.$result->getKey().'/'.Str::uuid().'.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 10,
            'uploaded_by_user_id' => $staff->getKey(),
            'uploaded_at' => now(),
        ]);
    }

    private function user(UserRole $role): User
    {
        $this->userSequence++;

        return User::forceCreate([
            'name' => 'Người kiểm thử '.$this->userSequence,
            'email' => 'review-attachment-'.$this->userSequence.'@example.invalid',
            'password' => 'test-only-password',
            'role' => $role,
            'email_verified_at' => now(),
            'approved_at' => $role === UserRole::Lecturer ? now() : null,
        ]);
    }

    private function projectWithResult(User $staff): array
    {
        $project = Project::create([
            'principal_student_id' => $this->user(UserRole::Student)->id,
            'supervisor_lecturer_id' => $this->user(UserRole::Lecturer)->id,
            'title' => 'Đề tài chứng cứ hội đồng',
            'status' => ProjectStatus::Received,
            'submitted_at' => now(),
        ]);

        return [$project, $this->createResult($project, $staff, 1)];
    }

    private function createResult(Project $project, User $staff, int $version): ProjectReviewResult
    {
        return $project->reviewResults()->create([
            'version_number' => $version,
            'reviewed_on' => now()->toDateString(),
            'outcome' => ReviewOutcome::Passed,
            'conclusion' => 'Kết luận công khai',
            'source_reference' => 'Căn cứ riêng tư',
            'recorded_by_user_id' => $staff->id,
            'recorded_at' => now(),
        ]);
    }

    private function pdf(string $name = 'danh-gia.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 100, 'application/pdf');
    }

    private function docx(string $name): UploadedFile
    {
        return UploadedFile::fake()->create($name, 100,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    }

    private function uploadUrl(Project $project, ProjectReviewResult $result): string
    {
        return route('school-staff.projects.review-results.attachments.store', [$project, $result]);
    }

    private function downloadUrl(Project $project, ProjectReviewResult $result, ProjectReviewResultAttachment $attachment): string
    {
        return route('school-staff.projects.review-results.attachments.download', [$project, $result, $attachment]);
    }

    private function deleteUrl(Project $project, ProjectReviewResult $result, ProjectReviewResultAttachment $attachment): string
    {
        return route('school-staff.projects.review-results.attachments.destroy', [$project, $result, $attachment]);
    }
}
