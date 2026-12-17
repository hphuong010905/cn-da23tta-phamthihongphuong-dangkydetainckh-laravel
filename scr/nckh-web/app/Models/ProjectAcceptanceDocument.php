<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Hidden(['stored_path'])]
class ProjectAcceptanceDocument extends Model
{
    public $timestamps = false;

    protected $fillable = ['document_type', 'title', 'description', 'original_name', 'stored_path', 'mime_type', 'size_bytes', 'uploaded_by_user_id', 'uploaded_at', 'finalization_submission_event_id'];

    protected function casts(): array
    {
        return ['uploaded_at' => 'datetime'];
    }
}
