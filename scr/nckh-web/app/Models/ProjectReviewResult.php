<?php

namespace App\Models;

use App\Enums\ReviewOutcome;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['project_id', 'version_number', 'reviewed_on', 'outcome', 'conclusion', 'recommendation_note', 'source_reference', 'reviewed_document_id', 'recorded_by_user_id', 'recorded_at', 'correction_reason'])]
class ProjectReviewResult extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'reviewed_on' => 'date',
            'outcome' => ReviewOutcome::class,
            'recorded_at' => 'datetime',
        ];
    }

    public function isEditableDraft(): bool
    {
        return $this->version_number === 1 && $this->correction_reason === null && $this->publication === null;
    }

    #[Scope]
    protected function currentForMinutes(Builder $query): void
    {
        $newer = fn ($versions) => $versions->selectRaw('1')->from('project_review_results as newer')
            ->whereColumn('newer.project_id', 'project_review_results.project_id')
            ->whereColumn('newer.version_number', '>', 'project_review_results.version_number');

        $query->where(fn ($results) => $results
            ->where(fn ($published) => $published->whereHas('publication')->whereNotExists(fn ($versions) => $newer($versions)
                ->join('project_review_result_publications', 'project_review_result_publications.project_review_result_id', '=', 'newer.id')))
            ->orWhere(fn ($draft) => $draft->where('version_number', 1)->whereNull('correction_reason')->whereNotExists($newer)));
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function reviewedDocument(): BelongsTo
    {
        return $this->belongsTo(ProjectDocument::class, 'reviewed_document_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public function publication(): HasOne
    {
        return $this->hasOne(ProjectReviewResultPublication::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ProjectReviewResultAttachment::class)->active()->orderBy('id');
    }

    public function minuteLinks(): HasMany
    {
        return $this->hasMany(ProjectReviewMinuteResult::class);
    }

    public function postReviewRequests(): HasMany
    {
        return $this->hasMany(ProjectPostReviewRequest::class, 'basis_review_result_id');
    }
}
