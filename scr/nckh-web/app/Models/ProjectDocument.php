<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;

#[Fillable(['project_id', 'uploaded_by_user_id', 'original_name', 'stored_path', 'mime_type', 'size_bytes', 'version_number', 'product_classifications'])]
class ProjectDocument extends Model
{
    protected function casts(): array
    {
        return ['product_classifications' => 'array'];
    }

    public static function supportsProductClassifications(): bool
    {
        return Schema::hasColumn('project_documents', 'product_classifications');
    }

    public static function productAttributes(?array $products): array
    {
        if ($products === null || ! self::supportsProductClassifications()) {
            return [];
        }

        return ['product_classifications' => array_map(fn (array $entry) => [
            'type' => $entry['type'],
            'quantity' => isset($entry['quantity']) ? (int) $entry['quantity'] : null,
        ], $products)];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    public function content(): HasOne
    {
        return $this->hasOne(ProjectDocumentContent::class);
    }

    public function postReviewSubmission(): HasOne
    {
        return $this->hasOne(ProjectPostReviewSubmission::class);
    }

    public function baselinePostReviewRequests(): HasMany
    {
        return $this->hasMany(ProjectPostReviewRequest::class, 'baseline_document_id');
    }
}
