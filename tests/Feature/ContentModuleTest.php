<?php

namespace Tests\Feature;

use App\Models\Content;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithCms;
use Tests\TestCase;

class ContentModuleTest extends TestCase
{
    use InteractsWithCms, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    public function test_content_index_renders_with_items(): void
    {
        $admin = $this->admin();
        Content::create(['type' => 'news', 'title' => 'A headline', 'status' => 'published']);

        $this->actingAs($admin)
            ->get(route('admin.news.index'))
            ->assertOk()
            ->assertSee('A headline');
    }

    public function test_the_edit_endpoint_returns_json_for_a_content_item(): void
    {
        $admin = $this->admin();
        $item = Content::create(['type' => 'news', 'title' => 'Editable', 'status' => 'draft']);

        $this->actingAs($admin)
            ->getJson(route('admin.news.edit', $item->id))
            ->assertOk()
            ->assertJsonPath('item.title', 'Editable');
    }

    public function test_an_editor_creates_content(): void
    {
        $editor = $this->userWithRole('editor');

        $this->actingAs($editor)->post(route('admin.news.store'), [
            'title' => 'Fresh news',
            'category' => 'Church life',
            'status' => 'draft',
            'author' => 'News desk',
        ])->assertRedirect(route('admin.news.index'));

        $this->assertDatabaseHas('contents', [
            'type' => 'news',
            'title' => 'Fresh news',
            'status' => 'draft',
        ]);
    }

    public function test_content_creation_requires_a_title_and_status(): void
    {
        $editor = $this->userWithRole('editor');

        $this->actingAs($editor)->post(route('admin.news.store'), [
            'title' => '',
            'status' => 'nonsense',
        ])->assertSessionHasErrors(['title', 'status']);
    }

    public function test_content_is_scoped_to_its_own_type(): void
    {
        $admin = $this->admin();
        $news = Content::create(['type' => 'news', 'title' => 'News only', 'status' => 'draft']);

        // A news record is invisible to the events module.
        $this->actingAs($admin)->get(route('admin.events.edit', $news->id))->assertNotFound();
        $this->actingAs($admin)->put(route('admin.events.update', $news->id), [
            'title' => 'Hijacked',
            'status' => 'draft',
        ])->assertNotFound();
    }

    public function test_an_editor_updates_content(): void
    {
        $editor = $this->userWithRole('editor');
        $item = Content::create(['type' => 'news', 'title' => 'Old', 'status' => 'draft']);

        $this->actingAs($editor)->put(route('admin.news.update', $item->id), [
            'title' => 'Updated',
            'status' => 'published',
        ])->assertRedirect(route('admin.news.index'));

        $this->assertSame('Updated', $item->fresh()->title);
        $this->assertSame('published', $item->fresh()->status);
    }

    public function test_publishing_toggles_the_status(): void
    {
        $editor = $this->userWithRole('editor');
        $item = Content::create(['type' => 'event', 'title' => 'Camp', 'status' => 'draft']);

        $this->actingAs($editor)->post(route('admin.events.toggle', $item->id))->assertRedirect();
        $this->assertSame('published', $item->fresh()->status);

        $this->actingAs($editor)->post(route('admin.events.toggle', $item->id))->assertRedirect();
        $this->assertSame('draft', $item->fresh()->status);
    }

    public function test_only_authorised_users_can_delete_content(): void
    {
        $editor = $this->userWithRole('editor');
        // Editor does not have content.delete in the seeded role.
        $item = Content::create(['type' => 'news', 'title' => 'Doomed', 'status' => 'draft']);

        $this->actingAs($editor)->delete(route('admin.news.destroy', $item->id))->assertForbidden();
        $this->assertDatabaseHas('contents', ['id' => $item->id]);

        $this->actingAs($this->admin())
            ->delete(route('admin.news.destroy', $item->id))
            ->assertRedirect();
        $this->assertDatabaseMissing('contents', ['id' => $item->id]);
    }

    public function test_bulk_publish_updates_selected_items(): void
    {
        $editor = $this->userWithRole('editor');
        $a = Content::create(['type' => 'article', 'title' => 'One', 'status' => 'draft']);
        $b = Content::create(['type' => 'article', 'title' => 'Two', 'status' => 'draft']);

        $this->actingAs($editor)->post(route('admin.articles.bulk'), [
            'action' => 'publish',
            'ids' => [$a->id, $b->id],
        ])->assertRedirect(route('admin.articles.index'));

        $this->assertSame('published', $a->fresh()->status);
        $this->assertSame('published', $b->fresh()->status);
    }

    public function test_bulk_delete_requires_the_delete_permission(): void
    {
        $editor = $this->userWithRole('editor');
        $item = Content::create(['type' => 'article', 'title' => 'Keep me', 'status' => 'draft']);

        $this->actingAs($editor)->post(route('admin.articles.bulk'), [
            'action' => 'delete',
            'ids' => [$item->id],
        ])->assertForbidden();

        $this->assertDatabaseHas('contents', ['id' => $item->id]);
    }

    public function test_csv_export_streams_the_filtered_rows(): void
    {
        $admin = $this->admin();
        Content::create(['type' => 'news', 'title' => 'Exported story', 'status' => 'published']);

        $response = $this->actingAs($admin)->get(route('admin.news.export'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
        $this->assertStringContainsString('Exported story', $response->streamedContent());
    }
}
