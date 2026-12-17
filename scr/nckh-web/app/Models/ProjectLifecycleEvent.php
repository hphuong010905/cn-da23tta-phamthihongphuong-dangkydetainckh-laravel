<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['event_type', 'from_stage', 'to_stage', 'review_result_id', 'inspection_id',
    'assignment_link_id', 'contract_id', 'extension_decision_id', 'acceptance_result_id', 'decision_link_id',
    'changed_by_user_id', 'reason', 'occurred_at', 'sequence_number', 'related_event_id'])]
class ProjectLifecycleEvent extends Model
{
    public const EXECUTION_STARTED = 'execution_started';
    public const PLAN_SUBMITTED = 'execution_plan_submitted';
    public const PLAN_CONFIRMED = 'execution_plan_confirmed';
    public const PLAN_RETURNED = 'execution_plan_returned';
    public const EXTENSION_APPROVED = 'extension_approved';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ProjectDecisionProject::class, 'assignment_link_id');
    }

    public function authorityDecision(): BelongsTo
    {
        return $this->belongsTo(ProjectDecisionProject::class, 'decision_link_id');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(ProjectContract::class);
    }

    public function extensionDecision(): BelongsTo
    {
        return $this->belongsTo(ProjectExtensionDecision::class);
    }

    public function reviewResult(): BelongsTo
    {
        return $this->belongsTo(ProjectReviewResult::class);
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(ProjectPostReviewInspection::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_user_id');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class, 'plan_submission_event_id');
    }

    public function planReview(): HasOne
    {
        return $this->hasOne(self::class, 'related_event_id');
    }
}
