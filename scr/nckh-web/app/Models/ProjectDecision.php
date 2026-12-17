<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['decision_number', 'decision_type', 'subject', 'issuing_authority', 'issued_on', 'effective_on',
    'original_name', 'stored_path', 'mime_type', 'size_bytes', 'recorded_by_user_id', 'recorded_at',
    'supersedes_decision_id', 'internal_note'])]
#[Hidden(['stored_path', 'internal_note'])]
class ProjectDecision extends Model
{
    public const ASSIGNMENT = 'assignment';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['issued_on' => 'date', 'effective_on' => 'date', 'recorded_at' => 'datetime'];
    }

    public function links(): HasMany
    {
        return $this->hasMany(ProjectDecisionProject::class);
    }
}
