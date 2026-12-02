<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithCms;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use InteractsWithCms, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    public function test_user_index_lists_users(): void
    {
        $admin = $this->admin();
        $this->userWithRole('viewer', ['name' => 'Amina Viewer']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Amina Viewer');
    }

    public function test_create_form_renders(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('Administrator');
    }

    public function test_edit_form_prefills_the_user(): void
    {
        $admin = $this->admin();
        $viewer = $this->userWithRole('viewer', ['name' => 'Editable Person']);

        $this->actingAs($admin)
            ->get(route('admin.users.edit', $viewer))
            ->assertOk()
            ->assertSee('Editable Person');
    }

    public function test_an_admin_can_create_a_user(): void
    {
        $admin = $this->admin();
        $editorRole = Role::where('slug', 'editor')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'New Editor',
            'email' => 'editor@tucasa.test',
            'password' => 'secret-pass-123',
            'role_id' => $editorRole->id,
            'is_active' => true,
        ])->assertRedirect(route('admin.users.index'));

        $created = User::where('email', 'editor@tucasa.test')->firstOrFail();
        $this->assertTrue($created->is_active);
        $this->assertSame($editorRole->id, $created->role_id);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('activity_logs', ['type' => 'success', 'subject' => 'editor@tucasa.test']);
    }

    public function test_user_creation_validates_input(): void
    {
        $admin = $this->admin();
        $existing = $this->userWithRole('viewer', ['email' => 'taken@tucasa.test']);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => '',
            'email' => 'taken@tucasa.test',
            'password' => 'short',
            'role_id' => $existing->role_id,
        ])->assertSessionHasErrors(['name', 'email', 'password']);
    }

    public function test_an_admin_can_update_a_user_and_role_change_notifies(): void
    {
        $admin = $this->admin();
        $viewer = $this->userWithRole('viewer');
        $editorId = Role::where('slug', 'editor')->value('id');

        $this->actingAs($admin)->put(route('admin.users.update', $viewer), [
            'name' => 'Promoted Viewer',
            'email' => $viewer->email,
            'role_id' => $editorId,
            'is_active' => true,
        ])->assertRedirect(route('admin.users.index'));

        $viewer->refresh();
        $this->assertSame('Promoted Viewer', $viewer->name);
        $this->assertSame($editorId, $viewer->role_id);
        $this->assertSame(1, $viewer->notifications()->count());
    }

    public function test_a_user_can_be_deactivated_and_reactivated(): void
    {
        $admin = $this->admin();
        $viewer = $this->userWithRole('viewer');

        $this->actingAs($admin)->post(route('admin.users.toggle', $viewer))->assertRedirect();
        $this->assertFalse($viewer->fresh()->is_active);

        $this->actingAs($admin)->post(route('admin.users.toggle', $viewer))->assertRedirect();
        $this->assertTrue($viewer->fresh()->is_active);
    }

    public function test_an_admin_cannot_deactivate_their_own_account(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.users.toggle', $admin))->assertRedirect();

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_the_last_administrator_cannot_be_removed(): void
    {
        // A delegate who can manage users but is not themselves an administrator.
        $managerRole = Role::create(['name' => 'User manager', 'slug' => 'user-manager']);
        $managerRole->syncPermissions(['users.view', 'users.update', 'users.delete']);
        $manager = User::factory()->create(['role_id' => $managerRole->id, 'is_active' => true]);

        // The only administrator in the system.
        $soleAdmin = $this->admin(['email' => 'sole-admin@tucasa.test']);
        $viewerId = Role::where('slug', 'viewer')->value('id');

        // Deactivating the last admin is refused by the lockout guard.
        $this->actingAs($manager)
            ->from(route('admin.users.index'))
            ->post(route('admin.users.toggle', $soleAdmin))
            ->assertRedirect()
            ->assertSessionHasErrors('role_id');

        $this->assertTrue($soleAdmin->fresh()->is_active);

        // Demoting the last admin to a non-admin role is likewise refused.
        $this->actingAs($manager)
            ->from(route('admin.users.edit', $soleAdmin))
            ->put(route('admin.users.update', $soleAdmin), [
                'name' => $soleAdmin->name,
                'email' => $soleAdmin->email,
                'role_id' => $viewerId,
                'is_active' => true,
            ])
            ->assertSessionHasErrors('role_id');

        $this->assertTrue($soleAdmin->fresh()->isAdmin());
    }

    public function test_an_admin_can_delete_another_user(): void
    {
        $admin = $this->admin();
        $viewer = $this->userWithRole('viewer');

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $viewer))
            ->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $viewer->id]);
        $this->assertDatabaseHas('activity_logs', ['type' => 'danger']);
    }

    public function test_bulk_actions_update_many_users(): void
    {
        $admin = $this->admin();
        $a = $this->userWithRole('viewer');
        $b = $this->userWithRole('viewer');

        $this->actingAs($admin)->post(route('admin.users.bulk'), [
            'action' => 'deactivate',
            'ids' => [$a->id, $b->id],
        ])->assertRedirect();

        $this->assertFalse($a->fresh()->is_active);
        $this->assertFalse($b->fresh()->is_active);
    }

    public function test_bulk_targets_cannot_include_the_acting_user(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.users.bulk'), [
            'action' => 'deactivate',
            'ids' => [$admin->id],
        ])->assertRedirect();

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertSame(0, ActivityLog::where('type', 'warning')->count());
    }
}
