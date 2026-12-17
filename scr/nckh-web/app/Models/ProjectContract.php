<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['assignment_link_id', 'contract_number', 'contract_title', 'signed_on',
    'research_start_on', 'research_due_on', 'original_name', 'stored_path', 'mime_type', 'size_bytes',
    'supersedes_contract_id', 'recorded_by_user_id', 'recorded_at', 'internal_note', 'published_at', 'published_by_user_id'])]
#[Hidden(['stored_path', 'internal_note'])]
class ProjectContract extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['signed_on' => 'date', 'research_start_on' => 'date', 'research_due_on' => 'date',
            'recorded_at' => 'datetime', 'published_at' => 'datetime'];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ProjectDecisionProject::class, 'assignment_link_id');
    }
}
