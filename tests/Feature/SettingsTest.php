<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\InteractsWithCms;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use InteractsWithCms, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    public function test_only_privileged_roles_reach_the_settings_page(): void
    {
        $this->actingAs($this->admin())->get(route('admin.settings.index'))->assertOk();
        $this->actingAs($this->userWithRole('editor'))->get(route('admin.settings.index'))->assertForbidden();
        $this->actingAs($this->userWithRole('viewer'))->get(route('admin.settings.index'))->assertForbidden();
    }

    public function test_settings_are_validated_and_persisted(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->from(route('admin.settings.index'))->put(route('admin.settings.update'), [
            'name' => 'TUCASA NTUC',
            'email' => 'not-an-email',
            'facebook' => 'not-a-url',
        ])->assertSessionHasErrors(['email', 'facebook']);

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'name' => 'TUCASA Updated',
            'tagline' => 'Faith and service',
            'email' => 'hello@tucasa.test',
            'facebook' => 'https://facebook.com/tucasa',
        ])->assertRedirect(route('admin.settings.index'));

        $this->assertSame('TUCASA Updated', Setting::where('key', 'name')->value('value'));
        $this->assertSame('hello@tucasa.test', Setting::where('key', 'email')->value('value'));
        $this->assertSame('TUCASA Updated', Setting::current()['name']);
    }

    public function test_settings_export_returns_a_json_snapshot(): void
    {
        $this->actingAs($this->admin())
            ->getJson(route('admin.settings.export'))
            ->assertOk()
            ->assertJsonStructure(['settings', 'pages', 'contents', 'messages', 'media', 'exported_at']);
    }

    public function test_demo_data_can_be_reset(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post(route('admin.settings.reset'))
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('toast', 'Demo data restored');
    }
}
