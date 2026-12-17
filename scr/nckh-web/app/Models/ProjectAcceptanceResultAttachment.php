<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Hidden(['stored_path'])]
class ProjectAcceptanceResultAttachment extends Model
{
    public $timestamps = false;

    protected $fillable = ['type', 'original_name', 'stored_path', 'mime_type', 'size_bytes', 'uploaded_by_user_id', 'upload_batch_id', 'status', 'uploaded_at'];

    protected function casts(): array
    {
        return ['uploaded_at' => 'datetime'];
    }
}
