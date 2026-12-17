<?php

namespace App\Support;

use App\Enums\PostReviewInspectionOutcome;
use App\Enums\ProjectStatus;
use App\Enums\ReviewOutcome;
use App\Models\Project;
use App\Models\ProjectPostReviewRequest;
use App\Models\ProjectPostReviewSubmission;
use App\Models\ProjectReviewResult;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class PostReviewWorkflow
{
    public const MAX_ATTEMPTS = 3;

    public function ready(): bool
    {
        return Schema::hasColumn('project_post_review_submissions', 'attempt_number')
            && Schema::hasColumn('project_post_review_inspections', 'outcome')
            && Schema::hasColumn('project_review_result_publications', 'completion_not_required_at');
    }

    public function latestResult(Project $project): ?ProjectReviewResult
    {
        return $project->reviewResults()->whereHas('publication')->with('publication')->orderByDesc('version_number')->first();
    }

    public function isPublishedPass(Project $project, ?ProjectReviewResult $result): bool
    {
        return $project->status === ProjectStatus::Received
            && $result?->outcome === ReviewOutcome::Passed && $result->publication !== null;
    }

    public function isCurrent(Project $project, ProjectPostReviewRequest $request, ?ProjectReviewResult $result): bool
    {
        return $request->project_id === $project->getKey()
            && $request->published_at !== null && $request->superseded_at === null
            && $this->isPublishedPass($project, $result)
            && $request->basis_review_result_id === $result->getKey()
            && $result->publication->completion_not_required_at === null
            && $project->postReviewRequests()->where('round_number', $request->round_number)
                ->whereKeyNot($request->getKey())->whereNull('superseded_at')->doesntExist()
            && $result->reviewed_document_id === $request->baseline_document_id
            && $project->documents()->whereKey($request->baseline_document_id)->exists()
            && $result->minuteLinks()->where('project_review_minute_id', $request->project_review_minute_id)->exists();
    }

    public function attempts(ProjectPostReviewRequest $request): Builder
    {
        return ProjectPostReviewSubmission::query()->whereHas('request', fn (Builder $query) => $query
            ->where('project_id', $request->project_id)->where('round_number', $request->round_number));
    }

    public function awaitingInspection(Builder $projects): Builder
    {
        return $projects->where('status', ProjectStatus::Received->value)
            ->whereHas('postReviewRequests', fn (Builder $requests) => $requests
                ->whereNotNull('published_at')->whereNull('superseded_at')
                ->whereHas('submissions', fn (Builder $submissions) => $submissions->whereDoesntHave('inspection'))
                ->whereHas('basisReviewResult', fn (Builder $results) => $results
                    ->where('outcome', ReviewOutcome::Passed->value)
                    ->whereColumn('project_review_results.project_id', 'project_post_review_requests.project_id')
                    ->whereColumn('reviewed_document_id', 'project_post_review_requests.baseline_document_id')
                    ->whereHas('minuteLinks', fn (Builder $minutes) => $minutes
                        ->whereColumn('project_review_minute_id', 'project_post_review_requests.project_review_minute_id'))
                    ->whereHas('publication', fn (Builder $publication) => $publication->whereNull('completion_not_required_at'))
                    ->whereNotExists(fn ($newer) => $newer->selectRaw('1')->from('project_review_results as newer')
                        ->whereColumn('newer.project_id', 'project_review_results.project_id')
                        ->join('project_review_result_publications as newer_publication', 'newer_publication.project_review_result_id', '=', 'newer.id')
                        ->whereColumn('newer.version_number', '>', 'project_review_results.version_number'))));
    }

    public function deadlinePassed(ProjectPostReviewRequest $request): bool
    {
        return $request->due_at !== null && now()->greaterThan($request->due_at);
    }

    public function submissionBlock(
        ProjectPostReviewRequest $request,
        bool $current,
        int $used,
        ?ProjectPostReviewSubmission $latest,
    ): ?string {
        if (! $current) {
            return 'Yêu cầu chưa có hiệu lực hoặc căn cứ công bố của yêu cầu không còn hiện hành.';
        }
        if ($latest?->project_post_review_request_id === $request->getKey()) {
            if ($latest->inspection === null) {
                return 'Hồ sơ đang chờ cán bộ kiểm tra.';
            }
            if ($latest->inspection->outcome !== PostReviewInspectionOutcome::Returned) {
                return $latest->inspection->outcome?->label() ?? 'Hồ sơ có kết quả kiểm tra lưu trước đây.';
            }
        }
        if ($this->deadlinePassed($request)) {
            return 'Đã hết hạn nộp hồ sơ hoàn thiện.';
        }
        if ($used >= self::MAX_ATTEMPTS) {
            return 'Đã sử dụng hết 3 lượt nộp trong vòng hoàn thiện này.';
        }

        return null;
    }
}
