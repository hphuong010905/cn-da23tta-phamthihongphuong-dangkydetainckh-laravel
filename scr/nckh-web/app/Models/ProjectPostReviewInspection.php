<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['project_post_review_submission_id', 'checked_by_user_id', 'checked_at', 'content_matches_file', 'discrepancy_note', 'internal_note'])]
class ProjectPostReviewInspection extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'checked_at' => 'datetime',
            'content_matches_file' => 'boolean',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(ProjectPostReviewSubmission::class, 'project_post_review_submission_id');
    }

    public function checkedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by_user_id');
    }
}
