<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

class Site
{
    /**
     * Site-wide settings (stored CMS values merged over the defaults).
     */
    public function settings(): array
    {
        return Setting::current();
    }

    /**
     * Pages that should appear in the public navigation, in order.
     * Only published pages toggled "show in menu" are included, and only
     * when a matching public route actually exists.
     */
    public function navPages(): Collection
    {
        return Page::query()
            ->where('nav', true)
            ->where('status', 'published')
            ->orderBy('position')
            ->get()
            ->filter(fn (Page $page) => Route::has($page->slug))
            ->values();
    }
}
