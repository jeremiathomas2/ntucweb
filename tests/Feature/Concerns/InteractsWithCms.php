<?php

namespace Tests\Feature\Concerns;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessSeeder;

trait InteractsWithCms
{
    /**
     * Seed the roles and permissions defined by the application.
     */
    protected function seedAccess(): void
    {
        $this->seed(AccessSeeder::class);
    }

    /**
     * Create a user bound to the given role slug.
     */
    protected function userWithRole(string $slug, array $attributes = []): User
    {
        $role = Role::where('slug', $slug)->firstOrFail();

        return User::factory()->create(array_merge([
            'role_id' => $role->id,
            'is_active' => true,
        ], $attributes));
    }

    /**
     * Create an active administrator (bypasses every permission check).
     */
    protected function admin(array $attributes = []): User
    {
        return $this->userWithRole('admin', $attributes);
    }
}
