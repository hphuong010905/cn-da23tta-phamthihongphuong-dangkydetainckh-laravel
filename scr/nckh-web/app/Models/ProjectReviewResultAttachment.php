<?php

namespace App\Models;

use App\Enums\ReviewResultAttachmentType;
use App\Enums\ReviewResultAttachmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['project_review_result_id', 'upload_batch_id', 'status', 'type', 'original_name', 'stored_path', 'mime_type', 'size_bytes', 'uploaded_by_user_id', 'uploaded_at'])]
#[Hidden(['stored_path'])]
class ProjectReviewResultAttachment extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'type' => ReviewResultAttachmentType::class,
            'status' => ReviewResultAttachmentStatus::class,
            'size_bytes' => 'integer',
            'uploaded_at' => 'datetime',
            'deletion_requested_at' => 'datetime',
        ];
    }

    public function result(): BelongsTo
    {
        return $this->belongsTo(ProjectReviewResult::class, 'project_review_result_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ReviewResultAttachmentStatus::Active->value)
            ->whereNull('deletion_requested_at');
    }
}
