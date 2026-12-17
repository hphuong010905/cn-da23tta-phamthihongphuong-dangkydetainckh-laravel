<?php

namespace App\Actions\Projects;

use App\Models\ReferenceTemplate;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ManageReferenceTemplate
{
    private const METADATA = ['template_code', 'template_name', 'category', 'description'];

    public function store(User $actor, array $details, UploadedFile $file): ReferenceTemplate
    {
        return $this->saveWithFile($file, function (array $upload) use ($actor, $details) {
            $latest = $this->lockedVersions($details['template_code'])->first();

            return ReferenceTemplate::create(Arr::only($details, self::METADATA) + $upload + [
                'version_number' => ($latest?->version_number ?? 0) + 1,
                'uploaded_by_user_id' => $actor->id,
            ]);
        });
    }

    public function update(User $actor, ReferenceTemplate $template, array $details, ?UploadedFile $file): void
    {
        $this->saveWithFile($file, function (array $upload) use ($actor, $template, $details) {
            $versions = $this->lockedVersions($template->template_code);
            $head = $this->requireLatest($versions, $template);
            $code = $details['template_code'] ?? $head->template_code;
            if ($code !== $head->template_code) {
                $destination = $this->lockedVersions($code);
                if (array_diff($destination->modelKeys(), $versions->modelKeys()) !== []) {
                    throw ValidationException::withMessages(['template_code' => 'Mã biểu mẫu đã được sử dụng.']);
                }

                ReferenceTemplate::query()->whereKey($versions->modelKeys())->update(['template_code' => $code]);
                $head->template_code = $code;
            }

            $changes = Arr::only($details, ['template_name', 'category', 'description']);
            foreach ($versions as $version) {
                if ($version->is($head) || $version->retired_at === null) {
                    $version->fill($changes)->save();
                }
            }

            if ($upload !== []) {
                ReferenceTemplate::create(Arr::only($head->getAttributes(), self::METADATA) + $upload + [
                    'version_number' => $head->version_number + 1,
                    'uploaded_by_user_id' => $actor->id,
                ]);
            }
        });
    }

    public function publish(User $actor, ReferenceTemplate $template): void
    {
        DB::transaction(function () use ($actor, $template) {
            $versions = $this->lockedVersions($template->template_code);
            $target = $versions->find($template->getKey());
            abort_unless($target, 404);
            $latestPublished = $versions->first(fn (ReferenceTemplate $version) => $version->published_at !== null);

            if ($target->published_at || $target->retired_at || $target->version_number <= ($latestPublished?->version_number ?? 0)) {
                throw ValidationException::withMessages(['template' => 'Phiên bản này đã được công bố, ngừng công bố hoặc có bản công bố mới hơn.']);
            }

            if (! Storage::disk('local')->exists($target->stored_path)) {
                throw ValidationException::withMessages(['template' => 'Tệp biểu mẫu hiện không có trong kho lưu trữ.']);
            }

            $now = now();
            ReferenceTemplate::query()->whereKey($versions->modelKeys())->published()
                ->update(['retired_at' => $now, 'retired_by_user_id' => $actor->id]);
            $target->forceFill(['published_at' => $now, 'published_by_user_id' => $actor->id])->save();
        }, 3);
    }

    public function unpublish(User $actor, ReferenceTemplate $template): void
    {
        DB::transaction(function () use ($actor, $template) {
            $target = $this->lockedVersions($template->template_code)->find($template->getKey());
            abort_unless($target, 404);

            if (! $target->isPublished()) {
                throw ValidationException::withMessages(['template' => 'Phiên bản này hiện không được công bố.']);
            }

            $target->forceFill(['retired_at' => now(), 'retired_by_user_id' => $actor->id])->save();
        }, 3);
    }

    public function archive(User $actor, ReferenceTemplate $template): void
    {
        DB::transaction(function () use ($actor, $template) {
            $versions = $this->lockedVersions($template->template_code);
            $this->requireLatest($versions, $template);

            ReferenceTemplate::query()->whereKey($versions->modelKeys())->whereNull('retired_at')
                ->update(['retired_at' => now(), 'retired_by_user_id' => $actor->id]);
        }, 3);
    }

    private function requireLatest(Collection $versions, ReferenceTemplate $template): ReferenceTemplate
    {
        $head = $versions->first();
        if (! $head?->is($template)) {
            throw ValidationException::withMessages(['template' => 'Biểu mẫu đã thay đổi. Vui lòng tải lại trang để thao tác trên phiên bản mới nhất.']);
        }

        return $head;
    }

    /** @return Collection<int, ReferenceTemplate> */
    private function lockedVersions(string $code): Collection
    {
        return ReferenceTemplate::query()->where('template_code', $code)
            ->latest('version_number')->lockForUpdate()->get();
    }

    private function saveWithFile(?UploadedFile $file, Closure $save): mixed
    {
        $disk = Storage::disk('local');
        $path = null;
        $upload = [];
        try {
            if ($file) {
                $name = (string) Str::uuid();
                $path = 'reference-templates/'.$name;
                if ($disk->putFileAs('reference-templates', $file, $name) !== $path) {
                    throw ValidationException::withMessages(['file' => 'Không thể lưu tệp biểu mẫu. Vui lòng thử lại.']);
                }
                $upload = [
                    'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
                    'stored_path' => $path,
                    'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                    'size_bytes' => $file->getSize(),
                ];
            }

            return DB::transaction(fn () => $save($upload), 3);
        } catch (Throwable $error) {
            if ($path !== null) {
                try {
                    if (! $disk->delete($path)) {
                        report(new \RuntimeException('Không thể dọn tệp biểu mẫu sau lỗi lưu.'));
                    }
                } catch (Throwable $cleanupError) {
                    report($cleanupError);
                }
            }

            if ($error instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['template_code' => 'Mã biểu mẫu vừa được thay đổi hoặc sử dụng. Vui lòng tải lại trang.']);
            }
            if ($error instanceof ValidationException) {
                throw $error;
            }

            report($error);

            throw ValidationException::withMessages(['template' => 'Không thể lưu biểu mẫu. Vui lòng thử lại.']);
        }
    }
}
