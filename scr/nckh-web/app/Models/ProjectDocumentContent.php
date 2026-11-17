<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['project_document_id', 'declared_title', 'research_field', 'objectives', 'research_methods', 'expected_products', 'entered_by_user_id', 'captured_at'])]
class ProjectDocumentContent extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['captured_at' => 'datetime'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(ProjectDocument::class, 'project_document_id');
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by_user_id');
    }
}
