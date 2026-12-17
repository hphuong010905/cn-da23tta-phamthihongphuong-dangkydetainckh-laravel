<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectAcceptanceRequest extends Model
{
    public $timestamps = false;

    protected $fillable = ['attempt_number', 'contract_id', 'completion_summary', 'products_summary', 'submitted_by_user_id', 'submitted_at', 'inspection_outcome', 'inspection_feedback', 'inspected_by_user_id', 'inspected_at', 'supervisor_reviewed_by_user_id', 'supervisor_reviewed_at', 'supervisor_review_outcome', 'supervisor_feedback', 'previous_acceptance_result_id', 'authorization_decision_link_id'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'inspected_at' => 'datetime', 'supervisor_reviewed_at' => 'datetime'];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ProjectAcceptanceDocument::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ProjectAcceptanceScheduleEvent::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(ProjectAcceptanceResult::class);
    }
}
