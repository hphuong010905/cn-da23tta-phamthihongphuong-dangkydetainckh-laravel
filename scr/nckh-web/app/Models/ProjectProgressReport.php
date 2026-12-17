<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['attempt_number', 'plan_submission_event_id', 'summary', 'uncompleted_explanation', 'proposals',
    'original_name', 'stored_path', 'mime_type', 'size_bytes', 'submitted_by_user_id', 'submitted_at'])]
#[Hidden(['stored_path'])]
class ProjectProgressReport extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProjectProgressReportItem::class, 'progress_report_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProjectProgressReview::class, 'progress_report_id');
    }
}
