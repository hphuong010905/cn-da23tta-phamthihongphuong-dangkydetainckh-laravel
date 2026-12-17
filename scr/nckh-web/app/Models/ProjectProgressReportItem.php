<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['project_milestone_id', 'milestone_update_id', 'planned_work_snapshot', 'execution_status', 'achieved_output', 'note'])]
class ProjectProgressReportItem extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['planned_work_snapshot' => 'array'];
    }
}
