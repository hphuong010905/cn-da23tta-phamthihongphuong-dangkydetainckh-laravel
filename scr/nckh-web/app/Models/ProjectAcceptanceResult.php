<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProjectAcceptanceResult extends Model
{
    public $timestamps = false;

    protected $fillable = ['acceptance_schedule_event_id', 'version_number', 'evaluated_on', 'result', 'classification', 'average_score', 'vote_count', 'conclusion', 'feedback', 'source_reference', 'correction_reason', 'recorded_by_user_id', 'recorded_at', 'finalization_due_at'];

    protected function casts(): array
    {
        return ['recorded_at' => 'datetime', 'finalization_due_at' => 'datetime', 'evaluated_on' => 'date'];
    }

    public function isEditableDraft(): bool
    {
        return (int) $this->version_number === 1 && $this->correction_reason === null && $this->publication === null;
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ProjectAcceptanceResultAttachment::class);
    }

    public function publication(): HasOne
    {
        return $this->hasOne(ProjectAcceptanceResultPublication::class);
    }
}
