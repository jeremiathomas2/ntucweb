<?php

namespace Tests\Feature;

use App\Models\MediaItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\InteractsWithCms;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use InteractsWithCms, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        Storage::fake('public');
    }

    public function test_the_media_library_renders(): void
    {
        $admin = $this->admin();
        MediaItem::create(['name' => 'banner.jpg', 'path' => 'media/banner.jpg', 'mime' => 'image/jpeg', 'size' => 1024]);

        $this->actingAs($admin)
            ->get(route('admin.media.index'))
            ->assertOk()
            ->assertSee('banner.jpg');
    }

    public function test_an_uploader_can_add_an_image(): void
    {
        $editor = $this->userWithRole('editor');

        $this->actingAs($editor)->post(route('admin.media.store'), [
            'image' => UploadedFile::fake()->image('photo.jpg', 400, 300),
        ])->assertRedirect(route('admin.media.index'));

        $item = MediaItem::firstOrFail();
        $this->assertSame('photo.jpg', $item->name);
        Storage::disk('public')->assertExists($item->path);
    }

    public function test_non_image_uploads_are_rejected(): void
    {
        $editor = $this->userWithRole('editor');

        $this->actingAs($editor)->post(route('admin.media.store'), [
            'image' => UploadedFile::fake()->create('payload.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('image');

        $this->assertDatabaseCount('media', 0);
    }

    public function test_a_read_only_role_cannot_delete_media(): void
    {
        $viewer = $this->userWithRole('viewer');
        $item = MediaItem::create(['name' => 'banner.jpg', 'path' => 'media/banner.jpg', 'mime' => 'image/jpeg', 'size' => 1024]);

        $this->actingAs($viewer)->delete(route('admin.media.destroy', $item))->assertForbidden();
        $this->assertDatabaseHas('media', ['id' => $item->id]);
    }

    public function test_an_administrator_can_delete_media(): void
    {
        $admin = $this->admin();
        Storage::disk('public')->put('media/banner.jpg', 'binary');
        $item = MediaItem::create(['name' => 'banner.jpg', 'path' => 'media/banner.jpg', 'mime' => 'image/jpeg', 'size' => 1024]);

        $this->actingAs($admin)->delete(route('admin.media.destroy', $item))->assertRedirect();

        $this->assertDatabaseMissing('media', ['id' => $item->id]);
        Storage::disk('public')->assertMissing('media/banner.jpg');
    }
}
