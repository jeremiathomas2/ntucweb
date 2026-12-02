<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithCms;
use Tests\TestCase;

class WorkflowIntegrationTest extends TestCase
{
    use InteractsWithCms, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    public function test_content_moves_from_draft_to_published_with_a_full_audit_trail(): void
    {
        $editor = $this->userWithRole('editor');

        // 1. The editor creates a draft.
        $this->actingAs($editor)->post(route('admin.news.store'), [
            'title' => 'Camp meeting recap',
            'category' => 'Church life',
            'status' => 'draft',
        ])->assertRedirect();

        $item = Content::ofType('news')->firstOrFail();
        $this->assertSame('draft', $item->status);

        // 2. It is visible to the module.
        $this->actingAs($editor)->get(route('admin.news.index'))
            ->assertOk()
            ->assertSee('Camp meeting recap');

        // 3. The editor publishes it.
        $this->actingAs($editor)->post(route('admin.news.toggle', $item->id))->assertRedirect();
        $this->assertSame('published', $item->fresh()->status);

        // 4. Aggregations reflect the new published record.
        $this->assertSame(1, Content::ofType('news')->where('status', 'published')->count());

        // 5. The workflow is recorded in the audit log by the editor.
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $editor->id,
            'message' => 'Created: Camp meeting recap',
        ]);
        $this->assertGreaterThanOrEqual(2, ActivityLog::where('user_id', $editor->id)->count());
    }

    public function test_a_new_user_is_onboarded_notified_audited_and_can_sign_in(): void
    {
        $admin = $this->admin();
        $editorRole = Role::where('slug', 'editor')->value('id');

        // 1. The administrator creates the account.
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Onboarded Editor',
            'email' => 'onboarded@tucasa.test',
            'password' => 'welcome-pass-1',
            'role_id' => $editorRole,
            'is_active' => true,
        ])->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'onboarded@tucasa.test')->firstOrFail();

        // 2. A welcome notification is delivered to the new user.
        $this->assertSame(1, $user->notifications()->count());
        $this->assertSame(1, $user->unreadNotifications()->count());

        // 3. The administrative action is audited.
        $this->assertDatabaseHas('activity_logs', ['subject' => 'onboarded@tucasa.test']);

        // 4. The new user can authenticate and reach the dashboard.
        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => 'onboarded@tucasa.test',
            'password' => 'welcome-pass-1',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);

        // 5. Their role grants content access but not user administration.
        $this->get(route('admin.news.index'))->assertOk();
        $this->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_a_permission_change_takes_effect_for_an_existing_session(): void
    {
        $admin = $this->admin();
        $viewer = $this->userWithRole('viewer');

        // The viewer starts without create rights.
        $this->actingAs($viewer)->post(route('admin.news.store'), [
            'title' => 'Blocked',
            'status' => 'draft',
        ])->assertForbidden();

        // The administrator grants content.create to the viewer role.
        $role = Role::where('slug', 'viewer')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.roles.update', $role), [
            'name' => 'Viewer',
            'slug' => 'viewer',
            'permissions' => ['content.view', 'pages.view', 'inbox.view', 'media.view', 'content.create'],
        ])->assertRedirect();

        // The same viewer can now create content. Re-resolve the user to
        // simulate the fresh model a new HTTP request would load.
        $this->actingAs($viewer->fresh())->post(route('admin.news.store'), [
            'title' => 'Now allowed',
            'status' => 'draft',
        ])->assertRedirect();

        $this->assertDatabaseHas('contents', ['title' => 'Now allowed']);
    }
}
