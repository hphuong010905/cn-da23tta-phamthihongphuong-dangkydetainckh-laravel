<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['project_id', 'basis_review_result_id', 'baseline_document_id', 'project_review_minute_id', 'round_number', 'revision_number', 'instructions', 'internal_note', 'due_at', 'created_by_user_id', 'published_by_user_id', 'published_at', 'superseded_at', 'superseded_by_user_id', 'supersedes_request_id'])]
#[Hidden(['internal_note'])]
class ProjectPostReviewRequest extends Model
{
    protected function casts(): array
    {
        return [
            'round_number' => 'integer',
            'revision_number' => 'integer',
            'due_at' => 'datetime',
            'published_at' => 'datetime',
            'superseded_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function basisReviewResult(): BelongsTo
    {
        return $this->belongsTo(ProjectReviewResult::class, 'basis_review_result_id');
    }

    public function baselineDocument(): BelongsTo
    {
        return $this->belongsTo(ProjectDocument::class, 'baseline_document_id');
    }

    public function reviewMinute(): BelongsTo
    {
        return $this->belongsTo(ProjectReviewMinute::class, 'project_review_minute_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by_user_id');
    }

    public function supersededBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'superseded_by_user_id');
    }

    public function supersedes(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supersedes_request_id');
    }

    public function replacement(): HasOne
    {
        return $this->hasOne(self::class, 'supersedes_request_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(ProjectPostReviewSubmission::class);
    }
}
