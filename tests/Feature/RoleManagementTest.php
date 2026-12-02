<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithCms;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use InteractsWithCms, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    public function test_role_index_renders(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertSee('Administrator')
            ->assertSee('Editor');
    }

    public function test_the_create_and_edit_forms_render(): void
    {
        $admin = $this->admin();
        $role = Role::where('slug', 'viewer')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.roles.create'))->assertOk()->assertSee('permissions');
        $this->actingAs($admin)->get(route('admin.roles.edit', $role))->assertOk()->assertSee('Viewer');
    }

    public function test_an_admin_can_create_a_role_with_permissions(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => 'Publisher',
            'slug' => 'publisher',
            'description' => 'Can publish content',
            'permissions' => ['content.view', 'content.publish'],
        ])->assertRedirect(route('admin.roles.index'));

        $role = Role::where('slug', 'publisher')->firstOrFail();
        $this->assertFalse($role->is_locked);
        $this->assertEqualsCanonicalizing(
            ['content.view', 'content.publish'],
            $role->permissions->pluck('slug')->all(),
        );
    }

    public function test_role_slug_must_be_unique_and_well_formed(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => 'Bad slug',
            'slug' => 'Not Valid!',
            'permissions' => [],
        ])->assertSessionHasErrors('slug');

        $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => 'Duplicate',
            'slug' => 'editor',
            'permissions' => [],
        ])->assertSessionHasErrors('slug');
    }

    public function test_an_admin_can_update_a_role_permissions(): void
    {
        $admin = $this->admin();
        $role = Role::where('slug', 'viewer')->firstOrFail();
        $this->assertFalse($role->permissions->contains('slug', 'content.create'));

        $this->actingAs($admin)->put(route('admin.roles.update', $role), [
            'name' => 'Viewer',
            'slug' => 'viewer',
            'permissions' => ['content.view', 'content.create'],
        ])->assertRedirect(route('admin.roles.index'));

        $this->assertEqualsCanonicalizing(
            ['content.view', 'content.create'],
            $role->fresh()->permissions->pluck('slug')->all(),
        );
    }

    public function test_the_identifier_of_a_built_in_role_cannot_change(): void
    {
        $admin = $this->admin();
        $role = Role::where('slug', 'viewer')->firstOrFail();

        $this->actingAs($admin)->from(route('admin.roles.edit', $role))->put(route('admin.roles.update', $role), [
            'name' => 'Viewer',
            'slug' => 'renamed-viewer',
            'permissions' => ['content.view'],
        ])->assertSessionHasErrors('slug');

        $this->assertSame('viewer', $role->fresh()->slug);
    }

    public function test_the_administrator_role_always_keeps_full_access(): void
    {
        $admin = $this->admin();
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $before = $adminRole->permissions()->count();

        $this->actingAs($admin)->put(route('admin.roles.update', $adminRole), [
            'name' => 'Administrator',
            'slug' => 'admin',
            'permissions' => [],
        ])->assertRedirect();

        $this->assertSame($before, $adminRole->fresh()->permissions()->count());
    }

    public function test_built_in_roles_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $role = Role::where('slug', 'viewer')->firstOrFail();

        $this->actingAs($admin)->delete(route('admin.roles.destroy', $role))->assertRedirect();

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_a_role_assigned_to_users_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $role = Role::create(['name' => 'Temp', 'slug' => 'temp']);
        \App\Models\User::factory()->create(['role_id' => $role->id, 'is_active' => true]);

        $this->actingAs($admin)->delete(route('admin.roles.destroy', $role))->assertRedirect();

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_an_unused_custom_role_can_be_deleted(): void
    {
        $admin = $this->admin();
        $role = Role::create(['name' => 'Temp', 'slug' => 'temp']);

        $this->actingAs($admin)->delete(route('admin.roles.destroy', $role))->assertRedirect();

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }
}
