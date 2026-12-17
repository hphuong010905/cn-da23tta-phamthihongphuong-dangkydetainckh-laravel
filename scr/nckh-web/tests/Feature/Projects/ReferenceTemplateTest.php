<?php

namespace Tests\Feature\Projects;

use App\Enums\UserRole;
use App\Models\ReferenceTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReferenceTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_verified_staff_can_manage_and_public_only_downloads_published_versions(): void
    {
        Storage::fake('local');
        $staff = User::factory()->create(['role' => UserRole::SchoolStaff]);
        $publisher = User::factory()->create(['role' => UserRole::SchoolStaff]);

        $this->get(route('staff.templates.index'))->assertRedirect(route('login'));
        foreach ([UserRole::Admin, UserRole::Lecturer, UserRole::Student] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'approved_at' => now()]));
            $this->get(route('staff.templates.index'))->assertForbidden();
            $this->post(route('staff.templates.store'), $this->data('first.pdf'))->assertForbidden();
            $this->post(route('staff.templates.publish', 1))->assertForbidden();
            $this->patch(route('staff.templates.update', 1), ['template_name' => 'Không được sửa'])->assertForbidden();
            $this->post(route('staff.templates.unpublish', 1))->assertForbidden();
            $this->delete(route('staff.templates.destroy', 1))->assertForbidden();
            $this->get(route('staff.templates.download', 1))->assertForbidden();
        }

        $this->actingAs(User::factory()->unverified()->create(['role' => UserRole::SchoolStaff]))
            ->get(route('staff.templates.index'))->assertRedirect(route('verification.notice'));

        $this->actingAs($staff)->get(route('staff.templates.index'))->assertOk();
        $this->post(route('staff.templates.store'), $this->data('first.pdf'))->assertSessionHasNoErrors();
        $first = ReferenceTemplate::sole();
        $this->assertSame('BM-01', $first->template_code);
        $this->assertSame(1, $first->version_number);
        $this->assertEquals($staff->id, $first->uploaded_by_user_id);
        $this->assertNull($first->published_at);
        $this->assertNull($first->published_by_user_id);
        $this->get(route('templates.download', $first))->assertNotFound();

        $this->post(route('staff.templates.publish', $first))->assertSessionHasNoErrors();
        $this->post(route('staff.templates.store'), $this->data('second.pdf'))->assertSessionHasNoErrors();
        $second = ReferenceTemplate::where('version_number', 2)->sole();
        $this->get(route('templates.download', $first))->assertDownload('first.pdf');
        $this->get(route('templates.download', $second))->assertNotFound();

        $this->actingAs($publisher)->post(route('staff.templates.publish', $second))->assertSessionHasNoErrors();
        $this->post(route('staff.templates.publish', $second))->assertSessionHasErrors('template');
        $this->post(route('staff.templates.publish', $first))->assertSessionHasErrors('template');
        $this->assertEquals($staff->id, $first->refresh()->published_by_user_id);
        $this->assertEquals($publisher->id, $first->retired_by_user_id);
        $this->assertEquals($publisher->id, $second->refresh()->published_by_user_id);
        $this->assertEquals($second->published_at, $first->retired_at);
        Storage::disk('local')->assertExists([$first->stored_path, $second->stored_path]);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->get(route('templates.index'))->assertOk()
            ->assertSee(route('templates.download', $second))->assertDontSee(route('templates.download', $first))
            ->assertDontSee($second->stored_path);
        $this->get(route('templates.download', $first))->assertNotFound();
        $this->get(route('templates.download', $second))->assertDownload('second.pdf');
    }

    public function test_invalid_uploads_and_missing_files_do_not_change_publication(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => UserRole::SchoolStaff]));

        $this->from(route('staff.templates.index'))->post(route('staff.templates.store'), [
            ...$this->data('invalid.exe'), 'template_code' => ['invalid'],
        ])->assertSessionHasErrors(['template_code', 'file']);
        $this->get(route('staff.templates.index'))->assertOk();
        $this->assertDatabaseCount('reference_templates', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());

        $this->post(route('staff.templates.store'), $this->data('first.pdf'))->assertSessionHasNoErrors();
        $first = ReferenceTemplate::sole();
        $this->post(route('staff.templates.publish', $first))->assertSessionHasNoErrors();
        $this->post(route('staff.templates.store'), $this->data('second.pdf'))->assertSessionHasNoErrors();
        $second = ReferenceTemplate::where('version_number', 2)->sole();
        Storage::disk('local')->delete($second->stored_path);

        $this->post(route('staff.templates.publish', $second))->assertSessionHasErrors('template');
        $this->assertNull($second->refresh()->published_at);
        $this->assertNull($first->refresh()->retired_at);
        $this->get(route('templates.download', $first))->assertDownload('first.pdf');
    }

    public function test_staff_updates_published_metadata_and_renames_the_group_with_a_new_file_version(): void
    {
        Storage::fake('local');
        $staff = User::factory()->create(['role' => UserRole::SchoolStaff]);
        $this->actingAs($staff)->post(route('staff.templates.store'), $this->data('first.pdf'))->assertSessionHasNoErrors();
        $first = ReferenceTemplate::sole();
        $this->post(route('staff.templates.publish', $first))->assertSessionHasNoErrors();
        $publication = $first->refresh()->published_at;
        $originalPath = $first->stored_path;

        $this->patch(route('staff.templates.update', $first), [
            'template_code' => ' bm-02 ',
            'template_name' => 'Phiếu tham khảo đã sửa',
            'description' => 'Nội dung mới',
            'category' => 'Kết quả',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('reference_templates', 1);
        $this->assertSame('BM-02', $first->refresh()->template_code);
        $this->assertEquals($publication, $first->published_at);
        $this->get(route('templates.index'))->assertOk()->assertSeeText('Phiếu tham khảo đã sửa')->assertSeeText('Nội dung mới');
        $this->get(route('templates.download', $first))->assertDownload('first.pdf');

        $this->patch(route('staff.templates.update', $first), [
            'file' => UploadedFile::fake()->create('new.pdf', 55, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $second = ReferenceTemplate::where('version_number', 2)->sole();
        $this->assertSame('BM-02', $second->template_code);
        $this->assertSame('Phiếu tham khảo đã sửa', $second->template_name);
        $this->assertNull($second->published_at);
        $this->assertSame($originalPath, $first->refresh()->stored_path);
        $this->get(route('templates.download', $second))->assertNotFound();
        $this->get(route('staff.templates.download', $second))->assertDownload('new.pdf');

        $this->patch(route('staff.templates.update', $second), ['template_code' => 'bm-03'])->assertSessionHasNoErrors();
        $this->assertSame(['BM-03', 'BM-03'], ReferenceTemplate::orderBy('id')->pluck('template_code')->all());
        $this->get(route('templates.download', $first))->assertDownload('first.pdf');
        $this->post(route('staff.templates.publish', $second))->assertSessionHasNoErrors();
        $this->assertSame([$second->id], ReferenceTemplate::published()->pluck('id')->all());
        $this->get(route('templates.download', $first))->assertNotFound();
        Storage::disk('local')->assertExists([$originalPath, $second->stored_path]);
    }

    public function test_unpublish_only_retires_the_active_version_and_deletion_archives_the_whole_template(): void
    {
        Storage::fake('local');
        $staff = User::factory()->create(['role' => UserRole::SchoolStaff]);
        $this->actingAs($staff)->post(route('staff.templates.store'), $this->data('first.pdf'))->assertSessionHasNoErrors();
        $first = ReferenceTemplate::sole();
        $this->post(route('staff.templates.publish', $first))->assertSessionHasNoErrors();
        $this->post(route('staff.templates.store'), $this->data('second.pdf'))->assertSessionHasNoErrors();
        $second = ReferenceTemplate::where('version_number', 2)->sole();

        $this->post(route('staff.templates.unpublish', $second))->assertSessionHasErrors('template');
        $this->post(route('staff.templates.unpublish', $first))->assertSessionHasNoErrors();
        $this->assertEquals($staff->id, $first->refresh()->retired_by_user_id);
        $this->assertNotNull($first->published_at);
        $this->assertNull($second->refresh()->retired_at);
        $this->get(route('templates.index'))->assertOk()->assertDontSeeText('Mẫu minh họa');
        $this->get(route('templates.download', $first))->assertNotFound();
        $this->get(route('staff.templates.download', $first))->assertDownload('first.pdf');
        $this->post(route('staff.templates.publish', $first))->assertSessionHasErrors('template');

        $this->post(route('staff.templates.publish', $second))->assertSessionHasNoErrors();
        $this->patch(route('staff.templates.update', $second), [
            'file' => UploadedFile::fake()->create('third.pdf', 50, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $third = ReferenceTemplate::where('version_number', 3)->sole();
        $this->post(route('staff.templates.store'), ['template_code' => 'OTHER', 'template_name' => 'Mẫu riêng'] + $this->data('other.pdf'))
            ->assertSessionHasNoErrors();
        $other = ReferenceTemplate::where('template_code', 'OTHER')->sole();
        $this->post(route('staff.templates.publish', $other))->assertSessionHasNoErrors();

        $this->delete(route('staff.templates.destroy', $second))->assertSessionHasErrors('template');
        $this->delete(route('staff.templates.destroy', $third))->assertSessionHasNoErrors();
        $versions = ReferenceTemplate::where('template_code', 'BM-01')->orderBy('version_number')->get();
        $this->assertCount(3, $versions);
        foreach ($versions as $version) {
            $this->assertNotNull($version->retired_at);
            Storage::disk('local')->assertExists($version->stored_path);
            $this->get(route('templates.download', $version))->assertNotFound();
        }
        $this->post(route('staff.templates.publish', $third))->assertSessionHasErrors('template');
        $this->get(route('staff.templates.index'))->assertOk()
            ->assertSeeText('Đã lưu trữ')->assertSeeText('Lịch sử phiên bản (3)');
        $this->get(route('templates.index'))->assertOk()->assertSeeText('Mẫu riêng')->assertDontSeeText('Mẫu minh họa');
        $this->get(route('templates.download', $other))->assertDownload('other.pdf');
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->get(route('staff.templates.download', $third))->assertRedirect(route('login'));
    }

    public function test_conflicting_code_and_invalid_new_file_do_not_merge_groups_or_leave_new_files(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => UserRole::SchoolStaff]));
        $this->post(route('staff.templates.store'), $this->data('first.pdf'))->assertSessionHasNoErrors();
        $this->post(route('staff.templates.store'), ['template_code' => 'OTHER'] + $this->data('other.pdf'))->assertSessionHasNoErrors();
        $first = ReferenceTemplate::where('template_code', 'BM-01')->sole();
        $files = Storage::disk('local')->allFiles('reference-templates');

        $this->patch(route('staff.templates.update', $first), [
            'template_code' => 'other',
            'template_name' => 'Không đổi',
            'file' => UploadedFile::fake()->create('new.pdf', 50, 'application/pdf'),
        ])->assertSessionHasErrors('template_code');
        $this->patch(route('staff.templates.update', $first), [
            'file' => UploadedFile::fake()->create('wrong.exe', 50, 'application/pdf'),
        ])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('reference_templates', 2);
        $this->assertSame('BM-01', $first->refresh()->template_code);
        $this->assertSame('Mẫu minh họa', $first->template_name);
        $this->assertSame($files, Storage::disk('local')->allFiles('reference-templates'));
    }

    public function test_management_paginates_by_code_with_history_kept_together(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => UserRole::SchoolStaff]));
        $this->post(route('staff.templates.store'), $this->data('first.pdf'))->assertSessionHasNoErrors();
        $first = ReferenceTemplate::sole();
        foreach (range(2, 22) as $version) {
            $first->replicate()->forceFill(['stored_path' => "fake/$version", 'version_number' => $version])->save();
        }
        $this->post(route('staff.templates.store'), ['template_code' => 'OTHER'] + $this->data('other.pdf'))->assertSessionHasNoErrors();

        $this->get(route('staff.templates.index'))->assertOk()->assertViewHas('groups', fn ($groups) => $groups->total() === 2)
            ->assertSeeText('Lịch sử phiên bản (22)');
    }

    private function data(string $file): array
    {
        return [
            'template_code' => ' bm-01 ',
            'template_name' => 'Mẫu minh họa',
            'category' => 'Đăng ký',
            'file' => UploadedFile::fake()->create($file, 50, 'application/pdf'),
        ];
    }
}
