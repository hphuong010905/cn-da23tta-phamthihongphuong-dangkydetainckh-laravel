<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['reference_code', 'source_reference', 'meeting_on', 'meeting_location', 'original_name', 'stored_path', 'mime_type', 'size_bytes', 'recorded_by_user_id', 'recorded_at'])]
#[Hidden(['stored_path'])]
class ProjectReviewMinute extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'meeting_on' => 'date',
            'size_bytes' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    public function resultLinks(): HasMany
    {
        return $this->hasMany(ProjectReviewMinuteResult::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }
}
