<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['project_post_review_request_id', 'project_document_id', 'submitted_by_user_id', 'submitted_at', 'attempt_number'])]
class ProjectPostReviewSubmission extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'attempt_number' => 'integer'];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(ProjectPostReviewRequest::class, 'project_post_review_request_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(ProjectDocument::class, 'project_document_id');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }

    public function inspection(): HasOne
    {
        return $this->hasOne(ProjectPostReviewInspection::class);
    }
}
