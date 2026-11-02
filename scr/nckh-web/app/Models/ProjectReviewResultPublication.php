<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['project_review_result_id', 'published_by_user_id', 'published_at'])]
class ProjectReviewResultPublication extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function result(): BelongsTo
    {
        return $this->belongsTo(ProjectReviewResult::class, 'project_review_result_id');
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by_user_id');
    }
}
