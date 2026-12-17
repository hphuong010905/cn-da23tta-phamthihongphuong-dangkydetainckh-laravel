<?php

namespace App\Actions\Projects;

use App\Enums\ProjectStatus;
use App\Enums\ReviewOutcome;
use App\Models\Project;
use App\Models\ProjectPostReviewRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CreatePostReviewRequest
{
    public function handle(User $staff, Project $project, array $data, ?ProjectPostReviewRequest $replacing = null): ProjectPostReviewRequest
    {
        try {
            return DB::transaction(function () use ($staff, $project, $data, $replacing): ProjectPostReviewRequest {
                $locked = Project::query()->lockForUpdate()->findOrFail($project->getKey());
                Gate::forUser($staff)->authorize('managePostReview', $locked);
                if ($replacing !== null) {
                    abort_unless($replacing->project_id === $locked->getKey(), 404);
                }

                if ($locked->status !== ProjectStatus::Received) {
                    $this->reject('Hồ sơ cần được tiếp nhận trước khi lập yêu cầu hoàn thiện.');
                }
                $result = $locked->reviewResults()->whereHas('publication')->with('publication')->orderByDesc('version_number')->first();
                if (! $result || $result->outcome !== ReviewOutcome::Passed || $result->publication === null) {
                    $this->reject('Cần kết quả Đạt hiện hành đã công bố trước khi lập yêu cầu.');
                }
                if ($result->publication->completion_not_required_at !== null) {
                    $this->reject('Cán bộ đã xác nhận kết quả hiện hành không yêu cầu hoàn thiện.');
                }
                if (! $result->reviewed_document_id
                    || ! $locked->documents()->whereKey($result->reviewed_document_id)->exists()) {
                    $this->reject('Kết quả chưa gắn với tệp thuyết minh nền của đúng hồ sơ.');
                }
                if (! $result->minuteLinks()->where('project_review_minute_id', $data['project_review_minute_id'])->exists()) {
                    $this->reject('Biên bản được chọn không liên kết với kết quả hiện hành của hồ sơ.');
                }
                // All writers lock the project first, then the request rows.
                $requests = $locked->postReviewRequests()->orderBy('revision_number')->lockForUpdate()->get();
                $revision = 1;
                if ($replacing === null) {
                    if ($requests->isNotEmpty()) {
                        $this->reject('Hồ sơ đã có yêu cầu hoàn thiện. Chỉ có thể lập bản thay thế qua thao tác riêng khi căn cứ đã đổi.');
                    }
                } else {
                    $current = $requests->whereNull('superseded_at');
                    if ($current->count() !== 1 || $current->first()->getKey() !== $replacing->getKey()
                        || $requests->contains(fn ($item) => $item->round_number !== 1)) {
                        $this->reject('Yêu cầu cần thay thế không còn là bản hiện hành của vòng 1.');
                    }
                    $old = $current->first();
                    $oldBasis = $old->basisReviewResult;
                    if (! $oldBasis || $oldBasis->project_id !== $locked->getKey()
                        || $result->version_number <= $oldBasis->version_number) {
                        $this->reject('Chỉ được thay thế khi có phiên bản kết quả hội đồng mới hơn.');
                    }
                    $revision = $old->revision_number + 1;
                    if ($revision !== $requests->max('revision_number') + 1) {
                        $this->reject('Lịch sử phiên bản yêu cầu không nhất quán.');
                    }
                    $old->superseded_at = now();
                    $old->superseded_by_user_id = $staff->getKey();
                    $old->save();
                }

                return $locked->postReviewRequests()->create([
                    'basis_review_result_id' => $result->getKey(),
                    'baseline_document_id' => $result->reviewed_document_id,
                    'project_review_minute_id' => $data['project_review_minute_id'],
                    'round_number' => 1,
                    'revision_number' => $revision,
                    'supersedes_request_id' => $replacing?->getKey(),
                    'instructions' => $data['instructions'],
                    'internal_note' => $data['internal_note'] ?? null,
                    'due_at' => $data['due_at'] ?? null,
                    'created_by_user_id' => $staff->getKey(),
                ]);
            }, 1);
        } catch (UniqueConstraintViolationException $exception) {
            $this->reject('Yêu cầu vừa được cập nhật từ thao tác khác. Vui lòng tải lại trang.');
        }
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['post_review_request' => $message]);
    }
}
