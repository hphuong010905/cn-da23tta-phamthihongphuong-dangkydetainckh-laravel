<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['reported_status', 'achieved_results', 'difficulties', 'next_actions', 'original_name', 'stored_path',
    'mime_type', 'size_bytes', 'updated_by_user_id', 'reported_at', 'reviewed_by_user_id', 'reviewed_at',
    'review_outcome', 'supervisor_feedback'])]
#[Hidden(['stored_path'])]
class ProjectMilestoneUpdate extends Model
{
    public $timestamps = false;

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(ProjectMilestone::class, 'project_milestone_id');
    }

    protected function casts(): array
    {
        return ['reported_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }
}
