<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

#[Fillable(['template_code', 'template_name', 'category', 'description', 'version_number',
    'original_name', 'stored_path', 'mime_type', 'size_bytes', 'uploaded_by_user_id'])]
#[Hidden(['stored_path'])]
class ReferenceTemplate extends Model
{
    public static function publicationReady(): bool
    {
        return Schema::hasColumns('reference_templates', ['published_by_user_id', 'retired_by_user_id']);
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNotNull('published_at')->whereNull('retired_at');
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->retired_at === null;
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by_user_id');
    }

    public function retirer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'retired_by_user_id');
    }

    protected function casts(): array
    {
        return ['version_number' => 'integer', 'published_at' => 'datetime', 'retired_at' => 'datetime'];
    }
}
