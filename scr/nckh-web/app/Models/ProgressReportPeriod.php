<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['period_number', 'period_name', 'period_start_on', 'period_end_on', 'due_at', 'instructions',
    'created_by_user_id', 'published_at', 'published_by_user_id', 'cancelled_at', 'cancelled_by_user_id', 'cancellation_reason'])]
class ProgressReportPeriod extends Model
{
    protected function casts(): array
    {
        return ['period_start_on' => 'date', 'period_end_on' => 'date', 'due_at' => 'datetime',
            'published_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ProjectProgressReport::class);
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by_user_id');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by_user_id');
    }
}
