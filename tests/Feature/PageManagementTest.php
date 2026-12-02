<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithCms;
use Tests\TestCase;

class PageManagementTest extends TestCase
{
    use InteractsWithCms, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    public function test_the_pages_index_renders(): void
    {
        $admin = $this->admin();
        Page::create(['title' => 'About us', 'slug' => 'about', 'status' => 'published', 'position' => 1]);

        $this->actingAs($admin)
            ->get(route('admin.pages.index'))
            ->assertOk()
            ->assertSee('About us');
    }

    public function test_a_read_only_role_can_view_but_not_manage_pages(): void
    {
        $viewer = $this->userWithRole('viewer');
        $page = Page::create(['title' => 'Contact', 'slug' => 'contact', 'status' => 'published', 'position' => 1]);

        $this->actingAs($viewer)->get(route('admin.pages.index'))->assertOk();
        $this->actingAs($viewer)->post(route('admin.pages.toggleStatus', $page))->assertForbidden();
    }

    public function test_the_status_can_be_toggled(): void
    {
        $admin = $this->admin();
        $page = Page::create(['title' => 'About us', 'slug' => 'about', 'status' => 'published', 'position' => 1]);

        $this->actingAs($admin)->post(route('admin.pages.toggleStatus', $page))->assertRedirect();
        $this->assertSame('draft', $page->fresh()->status);
        $this->assertSame(1, ActivityLog::where('message', 'like', 'About us page%')->count());
    }

    public function test_a_page_can_be_added_to_or_removed_from_the_menu(): void
    {
        $admin = $this->admin();
        $page = Page::create(['title' => 'Give', 'slug' => 'give', 'status' => 'published', 'position' => 1, 'nav' => false]);

        $this->actingAs($admin)->post(route('admin.pages.toggleNav', $page), ['nav' => '1'])->assertRedirect();
        $this->assertTrue($page->fresh()->nav);

        $this->actingAs($admin)->post(route('admin.pages.toggleNav', $page), ['nav' => '0'])->assertRedirect();
        $this->assertFalse($page->fresh()->nav);
    }

    public function test_pages_can_be_reordered(): void
    {
        $admin = $this->admin();
        $a = Page::create(['title' => 'A', 'slug' => 'a', 'status' => 'published', 'position' => 0]);
        $b = Page::create(['title' => 'B', 'slug' => 'b', 'status' => 'published', 'position' => 1]);
        $c = Page::create(['title' => 'C', 'slug' => 'c', 'status' => 'published', 'position' => 2]);

        $this->actingAs($admin)->post(route('admin.pages.move', ['page' => $a, 'dir' => 'down']))->assertRedirect();

        $ordered = Page::orderBy('position')->pluck('slug')->all();
        $this->assertSame(['b', 'a', 'c'], $ordered);
    }
}
