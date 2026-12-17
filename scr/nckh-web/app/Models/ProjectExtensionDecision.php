<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Hidden(['stored_path', 'exception_reason'])]
class ProjectExtensionDecision extends Model
{
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';

    public $timestamps = false;

    protected $fillable = [
        'version_number', 'outcome', 'approved_due_on', 'decided_on', 'source_reference',
        'original_name', 'stored_path', 'mime_type', 'size_bytes', 'student_feedback',
        'recorded_by_user_id', 'recorded_at', 'published_at', 'published_by_user_id', 'exception_reason',
    ];

    protected function casts(): array
    {
        return ['approved_due_on' => 'date', 'decided_on' => 'date', 'published_at' => 'datetime', 'recorded_at' => 'datetime'];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(ProjectExtensionRequest::class, 'project_extension_request_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by_user_id');
    }
}
