<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['project_id', 'baseline_document_id', 'sequence_number', 'title', 'description', 'expected_output',
    'planned_start_on', 'planned_due_on', 'created_by_user_id'])]
class ProjectMilestone extends Model
{
    protected function casts(): array
    {
        return ['planned_start_on' => 'date', 'planned_due_on' => 'date'];
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ProjectMilestoneUpdate::class);
    }

    public function latestUpdate(): HasOne
    {
        return $this->hasOne(ProjectMilestoneUpdate::class)->latestOfMany();
    }
}
