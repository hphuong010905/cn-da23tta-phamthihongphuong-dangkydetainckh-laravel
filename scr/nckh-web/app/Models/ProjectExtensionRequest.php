<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Hidden(['stored_path'])]
class ProjectExtensionRequest extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'request_number', 'contract_id', 'previous_due_on', 'requested_due_on', 'completed_work', 'remaining_work',
        'reason', 'original_name', 'stored_path', 'mime_type', 'size_bytes', 'submitted_by_user_id', 'submitted_at',
        'supervisor_reviewed_by_user_id', 'supervisor_reviewed_at', 'supervisor_review_outcome', 'supervisor_feedback',
    ];

    protected function casts(): array
    {
        return ['previous_due_on' => 'date', 'requested_due_on' => 'date', 'submitted_at' => 'datetime', 'supervisor_reviewed_at' => 'datetime'];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(ProjectContract::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_reviewed_by_user_id');
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(ProjectExtensionDecision::class);
    }

    public function latestDecision(): HasOne
    {
        return $this->hasOne(ProjectExtensionDecision::class)->ofMany('version_number', 'max');
    }
}
