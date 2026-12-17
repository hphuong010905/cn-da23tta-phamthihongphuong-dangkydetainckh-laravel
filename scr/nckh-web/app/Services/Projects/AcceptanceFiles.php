<?php

namespace App\Services\Projects;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AcceptanceFiles
{
    public function transaction(array $uploads, Closure $action): mixed
    {
        $disk = Storage::disk('local');
        $paths = [];
        $files = [];
        try {
            foreach ($uploads as $kind => $upload) {
                $name = Str::uuid().'.'.strtolower($upload->getClientOriginalExtension());
                $path = 'acceptance/'.$name;
                $paths[] = $path;
                if ($upload->storeAs('acceptance', $name, 'local') !== $path) {
                    throw ValidationException::withMessages(['acceptance' => 'Không lưu được tệp nghiệm thu.']);
                }
                $files[$kind] = [
                    'original_name' => Str::limit($upload->getClientOriginalName(), 255, ''),
                    'stored_path' => $path, 'mime_type' => $upload->getMimeType(), 'size_bytes' => $upload->getSize(),
                ];
            }

            return DB::transaction(fn () => $action($files));
        } catch (Throwable $failure) {
            foreach ($paths as $path) {
                try {
                    if (! $disk->delete($path) && $disk->exists($path)) {
                        report(new \RuntimeException('Không dọn được tệp nghiệm thu sau khi giao dịch thất bại.'));
                    }
                } catch (Throwable $cleanupFailure) {
                    report($cleanupFailure);
                }
            }
            throw $failure;
        }
    }
}
