<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['reviewer_user_id', 'reviewer_role', 'outcome', 'feedback', 'reviewed_at'])]
#[Hidden(['internal_note'])]
class ProjectProgressReview extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }
}
