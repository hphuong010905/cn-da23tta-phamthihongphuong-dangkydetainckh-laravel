<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['principal_student_id', 'supervisor_lecturer_id', 'title', 'status', 'submitted_at'])]
class Project extends Model
{
    protected function casts(): array
    {
        return [
            'principal_student_id' => 'integer',
            'supervisor_lecturer_id' => 'integer',
            'status' => ProjectStatus::class,
            'submitted_at' => 'datetime',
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
}
