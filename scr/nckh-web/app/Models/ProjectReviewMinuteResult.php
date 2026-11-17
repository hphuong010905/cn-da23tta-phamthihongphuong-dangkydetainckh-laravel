<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['project_review_minute_id', 'project_review_result_id', 'linked_by_user_id', 'linked_at'])]
class ProjectReviewMinuteResult extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['linked_at' => 'datetime'];
    }

    public function minute(): BelongsTo
    {
        return $this->belongsTo(ProjectReviewMinute::class, 'project_review_minute_id');
    }

    public function result(): BelongsTo
    {
        return $this->belongsTo(ProjectReviewResult::class, 'project_review_result_id');
    }

    public function linkedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'linked_by_user_id');
    }
}
