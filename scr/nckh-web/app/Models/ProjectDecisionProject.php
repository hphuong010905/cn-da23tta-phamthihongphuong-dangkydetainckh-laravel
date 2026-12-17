<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['project_id', 'approved_document_id', 'assigned_start_on', 'assigned_due_on',
    'published_at', 'published_by_user_id'])]
class ProjectDecisionProject extends Model
{
    protected function casts(): array
    {
        return ['assigned_start_on' => 'date', 'assigned_due_on' => 'date', 'published_at' => 'datetime'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function decision(): BelongsTo
    {
        return $this->belongsTo(ProjectDecision::class, 'project_decision_id');
    }

    public function approvedDocument(): BelongsTo
    {
        return $this->belongsTo(ProjectDocument::class, 'approved_document_id');
    }
}
