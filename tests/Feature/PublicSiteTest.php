<?php

namespace Tests\Feature;

use Database\Seeders\CmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_public_page_renders(): void
    {
        $this->seed(CmsSeeder::class);

        foreach (['home', 'events', 'about', 'news', 'articles', 'blog', 'contacts'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }
}
