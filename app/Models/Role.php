<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'is_locked'];

    protected $casts = ['is_locked' => 'boolean'];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * The built-in super-admin role bypasses every permission check.
     */
    public function isAdmin(): bool
    {
        return $this->slug === 'admin';
    }

    /**
     * Replace the role's permissions with the given permission slugs.
     *
     * @param  array<int, string>  $slugs
     */
    public function syncPermissions(array $slugs): void
    {
        $this->permissions()->sync(
            Permission::whereIn('slug', $slugs)->pluck('id')->all()
        );
    }
}
