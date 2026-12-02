<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role_id', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Memoised permission slugs for the current request.
     *
     * @var array<int, string>|null
     */
    private ?array $permissionSlugs = null;

    public function isActive(): bool
    {
        return $this->is_active !== false;
    }

    /**
     * Super-admins bypass every permission check.
     */
    public function isAdmin(): bool
    {
        return $this->role !== null && $this->role->isAdmin();
    }

    /**
     * Does the user hold the given permission slug (via their role)?
     */
    public function hasPermission(string $slug): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return in_array($slug, $this->permissionSlugs(), true);
    }

    /**
     * @return array<int, string>
     */
    protected function permissionSlugs(): array
    {
        if ($this->permissionSlugs === null) {
            $this->permissionSlugs = $this->role !== null
                ? $this->role->permissions->pluck('slug')->all()
                : [];
        }

        return $this->permissionSlugs;
    }
}
