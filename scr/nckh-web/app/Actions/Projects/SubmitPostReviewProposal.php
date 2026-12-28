<?php

namespace App\Actions\Projects;

use App\Enums\InAppNotificationType;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectPostReviewSubmission;
use App\Models\User;
use App\Services\Notifications\InAppNotificationPublisher;
use App\Support\PostReviewWorkflow;
use Illuminate\Database\ConcurrencyErrorDetector;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PDOException;
use Throwable;

class SubmitPostReviewProposal
{
    public function __construct(private PostReviewWorkflow $workflow, private InAppNotificationPublisher $notifications) {}

    public function handle(User $student, Project $project, int $requestId, array $data, UploadedFile $file): ProjectPostReviewSubmission
    {
        $path = null;

        try {
            return DB::transaction(function () use ($student, $project, $requestId, $data, $file, &$path) {
                $locked = Project::query()->lockForUpdate()->findOrFail($project->getKey());
                Gate::forUser($student)->authorize('submitRevision', $locked);
                $request = $locked->postReviewRequests()->lockForUpdate()->findOrFail($requestId);
                $current = $this->workflow->isCurrent($locked, $request, $this->workflow->latestResult($locked));
                $round = $this->workflow->attempts($request)->with('inspection')->orderByDesc('attempt_number')->orderByDesc('id')->get();
                $reason = $this->workflow->submissionBlock($request, $current, $round->count(), $round->first());
                if ($reason !== null) {
                    throw ValidationException::withMessages(['post_review_submission' => $reason]);
                }

                $attempt = $round->count() + 1;
                if ((int) $data['expected_attempt'] !== $attempt) {
                    throw ValidationException::withMessages(['post_review_submission' => 'Lượt nộp đã thay đổi. Vui lòng kiểm tra hồ sơ trước khi gửi lại.']);
                }

                $directory = 'projects/'.$locked->getKey().'/documents';
                $filename = Str::uuid().'.'.mb_strtolower($file->getClientOriginalExtension());
                $path = $directory.'/'.$filename;
                if ($file->storeAs($directory, $filename, 'local') !== $path || ! Storage::disk('local')->exists($path)) {
                    throw ValidationException::withMessages(['proposal_file' => 'Không thể lưu tệp thuyết minh. Vui lòng chọn lại tệp và thử lại.']);
                }

                $document = $locked->documents()->create([
                    'uploaded_by_user_id' => $student->getKey(),
                    'original_name' => mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 255),
                    'stored_path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size_bytes' => $file->getSize(),
                    'version_number' => (int) $locked->documents()->max('version_number') + 1,
                ] + ProjectDocument::productAttributes($data['product_classifications'] ?? $locked->documents()
                    ->find($round->first()?->project_document_id ?? $request->baseline_document_id)?->product_classifications));
                $document->content()->create(Arr::only($data, [
                    'declared_title', 'research_field', 'objectives', 'research_methods', 'expected_products',
                ]) + [
                    'entered_by_user_id' => $student->getKey(),
                    'captured_at' => now(),
                ]);
                $submission = $request->submissions()->create([
                    'project_document_id' => $document->getKey(),
                    'submitted_by_user_id' => $student->getKey(),
                    'submitted_at' => now(),
                    'attempt_number' => $attempt,
                ]);
                $this->notifications->toVerifiedStaff(InAppNotificationType::PostReviewProposalSubmitted, $locked, $submission->getKey());

                return $submission;
            }, 1);
        } catch (Throwable $error) {
            if ($path !== null) {
                $this->removeUnreferencedFile($path);
            }
            if ($error instanceof PDOException && (new ConcurrencyErrorDetector)->causedByConcurrencyError($error)) {
                throw ValidationException::withMessages([
                    'post_review_submission' => 'Hồ sơ vừa được xử lý đồng thời. Vui lòng kiểm tra lịch sử trước khi gửi lại.',
                ]);
            }

            throw $error;
        }
    }

    private function removeUnreferencedFile(string $path): void
    {
        try {
            // A failed commit reply can be ambiguous. Keep the file if a record survived.
            if (ProjectDocument::query()->useWritePdo()->where('stored_path', $path)->exists()) {
                return;
            }
            $disk = Storage::disk('local');
            if (! $disk->exists($path) || $disk->delete($path)) {
                return;
            }
        } catch (Throwable $error) {
            report($error);
        }

        Log::critical('Cần đối soát tệp thuyết minh hoàn thiện sau giao dịch thất bại.', ['path' => $path]);
    }
}
