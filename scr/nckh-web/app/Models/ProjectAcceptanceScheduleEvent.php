<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectAcceptanceScheduleEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['council_decision_link_id', 'version_number', 'event_type', 'scheduled_at', 'location', 'reason', 'recorded_by_user_id', 'recorded_at'];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'recorded_at' => 'datetime'];
    }

    public function council(): BelongsTo
    {
        return $this->belongsTo(ProjectDecisionProject::class, 'council_decision_link_id');
    }
}
