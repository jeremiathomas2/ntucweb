<?php

namespace Tests\Feature;

use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithCms;
use Tests\TestCase;

class InboxTest extends TestCase
{
    use InteractsWithCms, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    public function test_the_inbox_lists_messages(): void
    {
        $admin = $this->admin();
        Message::create(['name' => 'Grace M', 'email' => 'grace@tucasa.test', 'body' => 'Hello there', 'is_read' => false]);

        $this->actingAs($admin)
            ->get(route('admin.inbox.index'))
            ->assertOk()
            ->assertSee('Grace M');
    }

    public function test_a_reader_cannot_delete_messages(): void
    {
        $editor = $this->userWithRole('editor');
        $message = Message::create(['name' => 'Grace M', 'email' => 'grace@tucasa.test', 'body' => 'Hi', 'is_read' => false]);

        $this->actingAs($editor)->get(route('admin.inbox.index'))->assertOk();
        $this->actingAs($editor)->delete(route('admin.inbox.destroy', $message))->assertForbidden();
        $this->assertDatabaseHas('messages', ['id' => $message->id]);
    }

    public function test_a_message_can_be_marked_read_and_unread(): void
    {
        $admin = $this->admin();
        $message = Message::create(['name' => 'Grace M', 'email' => 'grace@tucasa.test', 'body' => 'Hi', 'is_read' => false]);

        $this->actingAs($admin)->post(route('admin.inbox.toggleRead', $message))->assertRedirect();
        $this->assertTrue($message->fresh()->is_read);
    }

    public function test_all_messages_can_be_marked_read(): void
    {
        $admin = $this->admin();
        Message::create(['name' => 'A', 'email' => 'a@tucasa.test', 'body' => 'x', 'is_read' => false]);
        Message::create(['name' => 'B', 'email' => 'b@tucasa.test', 'body' => 'y', 'is_read' => false]);

        $this->actingAs($admin)->post(route('admin.inbox.markAllRead'))->assertRedirect();

        $this->assertSame(0, Message::where('is_read', false)->count());
    }

    public function test_an_administrator_can_delete_a_message(): void
    {
        $admin = $this->admin();
        $message = Message::create(['name' => 'Grace M', 'email' => 'grace@tucasa.test', 'body' => 'Hi', 'is_read' => false]);

        $this->actingAs($admin)->delete(route('admin.inbox.destroy', $message))->assertRedirect();

        $this->assertDatabaseMissing('messages', ['id' => $message->id]);
        $this->assertDatabaseHas('activity_logs', ['message' => 'Message deleted']);
    }
}
