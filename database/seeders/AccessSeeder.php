<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AccessSeeder extends Seeder
{
    /**
     * Permission catalogue, grouped for the role editor UI.
     *
     * @var array<string, array<string, string>>
     */
    public const PERMISSIONS = [
        'Content' => [
            'content.view' => 'View content',
            'content.create' => 'Create content',
            'content.update' => 'Edit content',
            'content.delete' => 'Delete content',
            'content.publish' => 'Publish content',
        ],
        'Pages' => [
            'pages.view' => 'View pages',
            'pages.manage' => 'Manage pages and menu',
        ],
        'Inbox' => [
            'inbox.view' => 'View inbox',
            'inbox.manage' => 'Delete messages',
        ],
        'Media' => [
            'media.view' => 'View media',
            'media.upload' => 'Upload media',
            'media.delete' => 'Delete media',
        ],
        'Settings' => [
            'settings.view' => 'View settings',
            'settings.manage' => 'Update site settings',
        ],
        'Users' => [
            'users.view' => 'View users',
            'users.create' => 'Create users',
            'users.update' => 'Update users',
            'users.delete' => 'Delete users',
        ],
        'Roles' => [
            'roles.view' => 'View roles',
            'roles.manage' => 'Manage roles and permissions',
        ],
        'Audit' => [
            'audit.view' => 'View audit log',
        ],
    ];

    /**
     * Built-in roles and the permission slugs they receive.
     *
     * @var array<string, array{name: string, description: string, locked: bool, permissions: array<int, string>}>
     */
    public const ROLES = [
        'admin' => [
            'name' => 'Administrator',
            'description' => 'Full access to every module and setting.',
            'locked' => true,
            'permissions' => ['*'],
        ],
        'editor' => [
            'name' => 'Editor',
            'description' => 'Manage content, media and pages; review the inbox.',
            'locked' => true,
            'permissions' => [
                'content.view', 'content.create', 'content.update', 'content.publish',
                'pages.view', 'inbox.view', 'media.view', 'media.upload', 'audit.view',
            ],
        ],
        'viewer' => [
            'name' => 'Viewer',
            'description' => 'Read-only access to content, pages, inbox and media.',
            'locked' => true,
            'permissions' => ['content.view', 'pages.view', 'inbox.view', 'media.view'],
        ],
    ];

    public function run(): void
    {
        $allSlugs = [];

        foreach (self::PERMISSIONS as $group => $items) {
            foreach ($items as $slug => $name) {
                Permission::updateOrCreate(
                    ['slug' => $slug],
                    ['name' => $name, 'group' => $group],
                );
                $allSlugs[] = $slug;
            }
        }

        foreach (self::ROLES as $slug => $definition) {
            $role = Role::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $definition['name'],
                    'description' => $definition['description'],
                    'is_locked' => $definition['locked'],
                ],
            );

            $slugs = $definition['permissions'] === ['*'] ? $allSlugs : $definition['permissions'];
            $role->syncPermissions($slugs);
        }

        // Grant the bootstrap administrator the admin role.
        $admin = User::where('email', 'admin@tucasantuc.com')->first();
        if ($admin) {
            $admin->forceFill(['role_id' => Role::where('slug', 'admin')->value('id')])->save();
        }

        // Any pre-existing user without a role becomes a viewer.
        User::whereNull('role_id')->update([
            'role_id' => Role::where('slug', 'viewer')->value('id'),
        ]);
    }

    /**
     * Permission slugs keyed as "group" => [slug => label] for UI display.
     */
    public static function catalogue(): array
    {
        return self::PERMISSIONS;
    }
}
