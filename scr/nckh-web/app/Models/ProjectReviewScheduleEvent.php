<?php

namespace App\Models;

use App\Enums\ReviewScheduleEventType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['project_id', 'version_number', 'event_type', 'scheduled_at', 'location', 'note', 'recorded_by_user_id', 'created_at'])]
class ProjectReviewScheduleEvent extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'event_type' => ReviewScheduleEventType::class,
            'scheduled_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }
}
