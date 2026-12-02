<?php

namespace Tests\Feature;

use App\Notifications\SystemNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithCms;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use InteractsWithCms, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    public function test_the_notifications_page_renders(): void
    {
        $user = $this->admin();
        $user->notify(new SystemNotification('Hello there', 'Body text', route('admin.dashboard'), 'info'));

        $this->actingAs($user)
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee('Hello there');
    }

    public function test_unread_notifications_can_all_be_marked_read(): void
    {
        $user = $this->admin();
        $user->notify(new SystemNotification('One'));
        $user->notify(new SystemNotification('Two'));

        $this->assertSame(2, $user->unreadNotifications()->count());

        $this->actingAs($user)
            ->post(route('admin.notifications.markAllRead'))
            ->assertRedirect();

        $this->assertSame(0, $user->fresh()->unreadNotifications()->count());
    }

    public function test_opening_a_notification_marks_it_read_and_redirects(): void
    {
        $user = $this->admin();
        $user->notify(new SystemNotification('Open me', 'Body', route('admin.users.index'), 'info'));

        $notification = $user->notifications()->firstOrFail();
        $this->assertNull($notification->read_at);

        $this->actingAs($user)
            ->post(route('admin.notifications.markRead', $notification->id))
            ->assertRedirect(route('admin.users.index'));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_a_user_cannot_open_another_users_notification(): void
    {
        $owner = $this->admin(['email' => 'owner@tucasa.test']);
        $other = $this->userWithRole('viewer', ['email' => 'other@tucasa.test']);

        $owner->notify(new SystemNotification('Private'));
        $notification = $owner->notifications()->firstOrFail();

        $this->actingAs($other)
            ->post(route('admin.notifications.markRead', $notification->id))
            ->assertNotFound();
    }

    public function test_a_user_can_delete_their_own_notification(): void
    {
        $user = $this->admin();
        $user->notify(new SystemNotification('Remove me'));
        $notification = $user->notifications()->firstOrFail();

        $this->actingAs($user)
            ->delete(route('admin.notifications.destroy', $notification->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);
    }
}
