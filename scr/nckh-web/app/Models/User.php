<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'password_version'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function isLocked(): bool
    {
        return $this->is_active === false;
    }

    public function accountStatusStamp(): ?string
    {
        return $this->getRawOriginal('account_status_changed_at');
    }

    public function passwordVersion(): ?int
    {
        $version = $this->getRawOriginal('password_version');

        return $version === null ? null : (int) $version;
    }

    public function accountStatusChangedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'account_status_changed_by_user_id');
    }

    public function principalProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'principal_student_id');
    }

    public function supervisedProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'supervisor_lecturer_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'is_active' => 'boolean',
            'account_status_changed_at' => 'datetime',
            'role' => UserRole::class,
            'password' => 'hashed',
        ];
    }
}
