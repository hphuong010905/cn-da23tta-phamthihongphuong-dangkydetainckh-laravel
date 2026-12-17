<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectAcceptanceResultPublication extends Model
{
    public $timestamps = false;

    protected $fillable = ['published_by_user_id', 'published_at'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }
}
