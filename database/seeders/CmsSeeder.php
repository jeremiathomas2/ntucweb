<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\Message;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class CmsSeeder extends Seeder
{
    /**
     * Seed the CMS with demo content. Safe to re-run (used by "Reset demo data").
     */
    public function run(): void
    {
        Content::query()->truncate();
        Page::query()->truncate();
        Message::query()->truncate();
        ActivityLog::query()->truncate();
        \App\Models\MediaItem::query()->truncate();
        Storage::disk('public')->deleteDirectory('media');

        $author = 'Communications office';
        $day = fn (int $offset) => now()->addDays($offset)->toDateString();

        $content = [
            'event' => [
                ['Annual camp meeting', 'published', 10, 'Main campus', $author, false],
                ['Youth leadership summit', 'published', 18, 'Auditorium', $author, false],
                ['Community health fair', 'draft', 38, 'Town square', $author, false],
                ['Pathfinder investiture', 'draft', 50, 'Central church', $author, false],
            ],
            'news' => [
                ['New church dedicated after two years of building', 'published', -3, 'Church life', 'News desk', true],
                ['Scholarships open for the new school year', 'published', -5, 'Education', $author, false],
                ['Mobile clinic reaches five more villages', 'published', -12, 'Health', $author, false],
                ['Union committee meets in January', 'draft', 0, 'Administration', $author, false],
            ],
            'article' => [
                ['Finding rest in a restless world', 'published', -20, 'Faith', $author, false],
                ['Reading the Gospels with fresh eyes', 'published', -30, 'Bible study', $author, false],
                ['Raising children who love to serve', 'draft', -2, 'Family', $author, false],
            ],
            'blog' => [
                ['A pastor’s notes from the road', 'published', 0, 'Stories', $author, false],
                ['Why I joined the music ministry', 'published', -7, 'Voices', $author, false],
                ['Ten years of Pathfinders', 'draft', -14, 'Youth', $author, false],
            ],
        ];

        foreach ($content as $type => $rows) {
            foreach ($rows as [$title, $status, $offset, $category, $authorName, $featured]) {
                Content::create([
                    'type' => $type,
                    'title' => $title,
                    'status' => $status,
                    'date' => $day($offset),
                    'category' => $category,
                    'author' => $authorName,
                    'body' => '',
                    'featured' => $featured,
                ]);
            }
        }

        $pages = [
            ['Home', 'home'],
            ['Events', 'events'],
            ['About', 'about'],
            ['News', 'news'],
            ['Articles', 'articles'],
            ['Blog', 'blog'],
            ['Contacts', 'contacts'],
        ];

        foreach ($pages as $position => [$title, $slug]) {
            Page::create([
                'title' => $title,
                'slug' => $slug,
                'status' => 'published',
                'nav' => true,
                'position' => $position,
            ]);
        }

        Message::create([
            'name' => 'Grace M.',
            'email' => 'grace@example.com',
            'body' => 'Please share the camp meeting registration deadline.',
            'is_read' => false,
        ]);
        Message::create([
            'name' => 'Joseph K.',
            'email' => 'joseph@example.com',
            'body' => 'Can our choir perform at the youth summit?',
            'is_read' => false,
        ]);
        Message::create([
            'name' => 'Neema S.',
            'email' => 'neema@example.com',
            'body' => 'Thank you for the health fair last month.',
            'is_read' => true,
        ]);

        Setting::resetDefaults();

        ActivityLog::record('CMS dashboard created');
    }
}
