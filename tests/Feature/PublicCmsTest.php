<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Message;
use App\Models\Page;
use App\Models\Setting;
use Database\Seeders\CmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CmsSeeder::class);
    }

    /* ---------------------------------------------------------------- Settings */

    public function test_site_settings_appear_on_the_public_site(): void
    {
        Setting::put('name', 'TUCASA Test');
        Setting::put('hero', 'A brand new headline');
        Setting::put('verse', 'A fresh verse for the whole site');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('TUCASA Test')
            ->assertSee('A brand new headline')
            ->assertSee('A fresh verse for the whole site');
    }

    public function test_contact_details_come_from_settings(): void
    {
        Setting::put('phone', '+255 700 000 000');
        Setting::put('email', 'hello@example.com');
        Setting::put('address', '12 Test Avenue');

        $this->get(route('contacts'))
            ->assertOk()
            ->assertSee('+255 700 000 000')
            ->assertSee('hello@example.com')
            ->assertSee('12 Test Avenue');
    }

    /* ------------------------------------------------------------ Navigation */

    public function test_navigation_labels_follow_the_pages_module(): void
    {
        Page::where('slug', 'blog')->update(['title' => 'Journal']);

        $this->get(route('home'))->assertOk()->assertSee('Journal');
    }

    public function test_draft_pages_are_removed_from_the_menu(): void
    {
        Page::where('slug', 'blog')->update(['status' => 'draft']);

        $this->get(route('home'))->assertOk()->assertDontSee('>Blog<');
    }

    public function test_pages_toggled_out_of_the_menu_disappear(): void
    {
        Page::where('slug', 'articles')->update(['nav' => false]);

        $this->get(route('home'))->assertOk()->assertDontSee('>Articles<');
    }

    /* --------------------------------------------------------------- Content */

    public function test_published_events_are_listed(): void
    {
        Content::create([
            'type' => 'event',
            'title' => 'Harvest festival',
            'status' => 'published',
            'date' => now()->addDays(5)->toDateString(),
            'category' => 'Town square',
            'author' => 'Desk',
            'body' => 'Come one, come all.',
        ]);

        $this->get(route('events'))
            ->assertOk()
            ->assertSee('Harvest festival')
            ->assertSee('Come one, come all.');
    }

    public function test_draft_events_are_not_listed(): void
    {
        Content::create([
            'type' => 'event',
            'title' => 'Secret planning retreat',
            'status' => 'draft',
            'date' => now()->addDays(5)->toDateString(),
            'category' => 'Private',
            'author' => 'Desk',
            'body' => '',
        ]);

        $this->get(route('events'))->assertOk()->assertDontSee('Secret planning retreat');
    }

    public function test_featured_news_is_highlighted(): void
    {
        Content::create([
            'type' => 'news',
            'title' => 'Historic camp meeting opens',
            'status' => 'published',
            'date' => now()->toDateString(),
            'category' => 'Church life',
            'author' => 'News desk',
            'body' => 'A record crowd gathered.',
            'featured' => true,
        ]);

        $this->get(route('news'))
            ->assertOk()
            ->assertSee('Historic camp meeting opens')
            ->assertSee('A record crowd gathered.');
    }

    public function test_home_highlights_the_next_upcoming_event(): void
    {
        Content::create([
            'type' => 'event',
            'title' => 'Soonest gathering',
            'status' => 'published',
            'date' => now()->addDays(3)->toDateString(),
            'category' => 'Campus',
            'author' => 'Desk',
            'body' => '',
        ]);

        $this->get(route('home'))->assertOk()->assertSee('Next: Soonest gathering');
    }

    public function test_published_articles_and_blog_posts_render(): void
    {
        Content::create([
            'type' => 'article',
            'title' => 'A quiet hour',
            'status' => 'published',
            'date' => now()->toDateString(),
            'category' => 'Faith',
            'author' => 'Desk',
            'body' => '',
        ]);
        Content::create([
            'type' => 'blog',
            'title' => 'Notes from the choir',
            'status' => 'published',
            'date' => now()->toDateString(),
            'category' => 'Voices',
            'author' => 'Choir',
            'body' => '',
        ]);

        $this->get(route('articles'))->assertOk()->assertSee('A quiet hour');
        $this->get(route('blog'))->assertOk()->assertSee('Notes from the choir');
    }

    /* --------------------------------------------------------- Contact form */

    public function test_contact_form_stores_a_message(): void
    {
        $this->post(route('contacts.store'), [
            'name' => 'Amina',
            'email' => 'amina@example.com',
            'body' => 'Please pray for my family.',
        ])->assertRedirect(route('contacts'))
            ->assertSessionHas('contact_status');

        $this->assertDatabaseHas('messages', [
            'name' => 'Amina',
            'email' => 'amina@example.com',
            'body' => 'Please pray for my family.',
            'is_read' => false,
        ]);
    }

    public function test_contact_form_rejects_invalid_input(): void
    {
        $this->from(route('contacts'))
            ->post(route('contacts.store'), ['name' => '', 'email' => 'not-an-email', 'body' => ''])
            ->assertRedirect(route('contacts'))
            ->assertSessionHasErrors(['name', 'email', 'body']);

        // Only the three seeded messages exist.
        $this->assertDatabaseCount('messages', 3);
    }

    public function test_contact_form_shows_confirmation_after_submitting(): void
    {
        $this->followingRedirects()
            ->post(route('contacts.store'), [
                'name' => 'Joseph',
                'email' => 'joseph@example.com',
                'body' => 'Looking forward to the summit.',
            ])
            ->assertOk()
            ->assertSee('Thank you — your message has been sent');
    }
}
