<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['principal_student_id', 'supervisor_lecturer_id', 'title', 'status', 'submitted_at'])]
class Project extends Model
{
    public function scopeUnfinished(Builder $query): Builder
    {
        $query->whereNull('closed_at');
        $finishedStatuses = ProjectStatus::finishedValues();

        return $finishedStatuses === [] ? $query : $query->whereNotIn('status', $finishedStatuses);
    }

    protected function casts(): array
    {
        return [
            'principal_student_id' => 'integer',
            'supervisor_lecturer_id' => 'integer',
            'status' => ProjectStatus::class,
            'submitted_at' => 'datetime',
            'execution_started_on' => 'date',
            'original_due_on' => 'date',
            'current_due_on' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    public function principalStudent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'principal_student_id');
    }

    public function supervisorLecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_lecturer_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ProjectDocument::class);
    }

    public function revisionRequests(): HasMany
    {
        return $this->hasMany(ProjectRevisionRequest::class);
    }

    public function openRevisionRequest(): HasOne
    {
        return $this->hasOne(ProjectRevisionRequest::class)->whereNull('resolved_at');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ProjectStatusHistory::class);
    }

    public function reviewScheduleEvents(): HasMany
    {
        return $this->hasMany(ProjectReviewScheduleEvent::class);
    }

    public function reviewResults(): HasMany
    {
        return $this->hasMany(ProjectReviewResult::class);
    }

    public function reviewMinuteLinks(): HasManyThrough
    {
        return $this->hasManyThrough(
            ProjectReviewMinuteResult::class,
            ProjectReviewResult::class,
            'project_id',
            'project_review_result_id',
        );
    }

    public function postReviewRequests(): HasMany
    {
        return $this->hasMany(ProjectPostReviewRequest::class);
    }

    public function assignmentLinks(): HasMany
    {
        return $this->hasMany(ProjectDecisionProject::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(ProjectContract::class);
    }

    public function lifecycleEvents(): HasMany
    {
        return $this->hasMany(ProjectLifecycleEvent::class);
    }

    public function progressPeriods(): HasMany
    {
        return $this->hasMany(ProgressReportPeriod::class);
    }

    public function extensionRequests(): HasMany
    {
        return $this->hasMany(ProjectExtensionRequest::class);
    }

    public function acceptanceRequests(): HasMany
    {
        return $this->hasMany(ProjectAcceptanceRequest::class);
    }
}
