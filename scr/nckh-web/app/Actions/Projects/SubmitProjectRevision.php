<?php

namespace App\Actions\Projects;

use App\Enums\ProjectStatus;
use App\Enums\InAppNotificationType;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\User;
use App\Services\Notifications\InAppNotificationPublisher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SubmitProjectRevision
{
    public function __construct(private readonly InAppNotificationPublisher $notifications) {}

    public function handle(User $student, Project $project, UploadedFile $file, ?array $products = null): Project
    {
        $storedPath = null;

        try {
            return DB::transaction(function () use ($student, $project, $file, $products, &$storedPath): Project {
                $locked = Project::query()->lockForUpdate()->findOrFail($project->getKey());
                Gate::forUser($student)->authorize('submitRevision', $locked);
                abort_unless($locked->status === ProjectStatus::SupplementationRequested, 409, 'Hồ sơ chưa có yêu cầu bổ sung hợp lệ.');

                $openRequests = $locked->openRevisionRequest()->limit(2)->get();
                abort_unless($openRequests->count() === 1, 409, 'Yêu cầu bổ sung của hồ sơ không hợp lệ.');
                $revisionRequest = $openRequests->first();
                $previous = $locked->documents()->orderByDesc('version_number')->first();
                $version = (int) $previous?->version_number + 1;

                $storedPath = $file->storeAs(
                    'projects/'.$locked->getKey().'/documents',
                    Str::uuid().'.'.mb_strtolower($file->getClientOriginalExtension()),
                    'local'
                );
                if ($storedPath === false) {
                    throw new RuntimeException('Không thể lưu tệp thuyết minh bổ sung.');
                }

                $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));
                $document = $locked->documents()->create([
                    'uploaded_by_user_id' => $student->getKey(),
                    'original_name' => mb_substr($originalName, 0, 255),
                    'stored_path' => $storedPath,
                    'mime_type' => $file->getMimeType(),
                    'size_bytes' => $file->getSize(),
                    'version_number' => $version,
                ] + ProjectDocument::productAttributes($products ?? $previous?->product_classifications));

                if ($document->project_id !== $revisionRequest->project_id) {
                    throw new RuntimeException('Tài liệu bổ sung không thuộc hồ sơ.');
                }

                $revisionRequest->resolved_at = now();
                $revisionRequest->resolved_document_id = $document->getKey();
                $revisionRequest->save();

                $locked->status = ProjectStatus::Submitted;
                $locked->save();
                $locked->statusHistories()->create([
                    'from_status' => ProjectStatus::SupplementationRequested->value,
                    'to_status' => ProjectStatus::Submitted->value,
                    'changed_by_user_id' => $student->getKey(),
                    'created_at' => now(),
                ]);

                $this->notifications->toVerifiedStaff(InAppNotificationType::ProjectRevisionSubmitted, $locked, $document->getKey());

                return $locked;
            }, 1);
        } catch (Throwable $exception) {
            if (is_string($storedPath) && $storedPath !== '') {
                try {
                    if (! Storage::disk('local')->delete($storedPath)) {
                        Log::critical('Không thể dọn tệp thuyết minh bổ sung sau khi giao dịch thất bại.', [
                            'path' => $storedPath,
                        ]);
                    }
                } catch (Throwable $cleanupException) {
                    Log::critical('Dọn tệp thuyết minh bổ sung gặp lỗi sau khi giao dịch thất bại.', [
                        'path' => $storedPath,
                        'error' => $cleanupException->getMessage(),
                    ]);
                }
            }

            throw $exception;
        }
    }
}
