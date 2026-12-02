<?php

namespace Tests\Feature;

use App\Models\Content;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithCms;
use Tests\TestCase;

class RbacAuthorizationTest extends TestCase
{
    use InteractsWithCms, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    public function test_admin_reaches_every_admin_module(): void
    {
        $admin = $this->admin();

        foreach ([
            'admin.dashboard',
            'admin.news.index',
            'admin.events.index',
            'admin.pages.index',
            'admin.inbox.index',
            'admin.media.index',
            'admin.settings.index',
            'admin.users.index',
            'admin.roles.index',
            'admin.activity.index',
            'admin.notifications.index',
        ] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
    }

    public function test_viewer_can_read_content_but_cannot_create_it(): void
    {
        $viewer = $this->userWithRole('viewer');

        $this->actingAs($viewer)->get(route('admin.news.index'))->assertOk();

        $this->actingAs($viewer)->post(route('admin.news.store'), [
            'title' => 'Should not be created',
            'status' => 'draft',
        ])->assertForbidden();

        $this->assertDatabaseMissing('contents', ['title' => 'Should not be created']);
    }

    public function test_viewer_cannot_reach_user_or_role_management(): void
    {
        $viewer = $this->userWithRole('viewer');

        $this->actingAs($viewer)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('admin.roles.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('admin.activity.index'))->assertForbidden();
    }

    public function test_editor_can_publish_content(): void
    {
        $editor = $this->userWithRole('editor');

        $item = Content::create([
            'type' => 'news',
            'title' => 'Draft story',
            'status' => 'draft',
        ]);

        $this->actingAs($editor)
            ->post(route('admin.news.toggle', $item->id))
            ->assertRedirect();

        $this->assertSame('published', $item->fresh()->status);
    }

    public function test_editor_cannot_manage_users(): void
    {
        $editor = $this->userWithRole('editor');

        $this->actingAs($editor)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($editor)->post(route('admin.users.store'), [
            'name' => 'Sneaky',
            'email' => 'sneaky@tucasa.test',
            'password' => 'password123',
        ])->assertForbidden();
    }

    public function test_sidebar_only_lists_permitted_modules(): void
    {
        $viewer = $this->userWithRole('viewer');

        $this->actingAs($viewer)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.users.index'), false)
            ->assertDontSee(route('admin.activity.index'), false)
            ->assertSee(route('admin.news.index'), false);
    }
}
