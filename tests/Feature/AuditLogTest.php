<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Content;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithCms;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use InteractsWithCms, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    public function test_the_audit_log_renders_recorded_entries(): void
    {
        $admin = $this->admin();
        ActivityLog::record('Something notable happened', ['type' => 'success']);

        $this->actingAs($admin)
            ->get(route('admin.activity.index'))
            ->assertOk()
            ->assertSee('Something notable happened');
    }

    public function test_actions_are_recorded_with_an_actor(): void
    {
        $editor = $this->userWithRole('editor');

        $this->actingAs($editor)->post(route('admin.news.store'), [
            'title' => 'Audited story',
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $editor->id,
            'message' => 'Created: Audited story',
            'type' => 'info',
        ]);
    }

    public function test_the_audit_log_can_be_filtered_by_type(): void
    {
        $admin = $this->admin();
        ActivityLog::record('Warning event', ['type' => 'warning']);
        ActivityLog::record('Danger event', ['type' => 'danger']);

        // Push both entries out of the topbar's recent-activity window.
        foreach (range(1, 3) as $i) {
            ActivityLog::record("Filler {$i}", ['type' => 'info']);
        }

        $this->actingAs($admin)
            ->get(route('admin.activity.index', ['type' => 'danger']))
            ->assertOk()
            ->assertSee('Danger event')
            ->assertDontSee('Warning event');
    }

    public function test_the_audit_log_can_be_searched(): void
    {
        $admin = $this->admin();
        ActivityLog::record('Deleted role: Temp');
        ActivityLog::record('Created user: alpha@tucasa.test', ['subject' => 'alpha@tucasa.test']);

        // Push both entries out of the topbar's recent-activity window.
        foreach (range(1, 3) as $i) {
            ActivityLog::record("Filler {$i}", ['type' => 'info']);
        }

        $this->actingAs($admin)
            ->get(route('admin.activity.index', ['q' => 'alpha@tucasa.test']))
            ->assertOk()
            ->assertSee('alpha@tucasa.test')
            ->assertDontSee('Deleted role: Temp');
    }

    public function test_the_audit_log_exports_to_csv(): void
    {
        $admin = $this->admin();
        ActivityLog::record('Exported audit line', ['type' => 'info']);

        $response = $this->actingAs($admin)->get(route('admin.activity.export'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
        $this->assertStringContainsString('Exported audit line', $response->streamedContent());
    }

    public function test_core_models_record_audit_entries(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.events.store'), [
            'title' => 'Audited event',
            'status' => 'draft',
        ]);

        $this->assertSame(1, ActivityLog::where('message', 'Created: Audited event')->count());
        $this->assertSame(1, Content::ofType('event')->count());
    }
}
