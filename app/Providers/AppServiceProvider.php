<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Site;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Permission-backed abilities: @can('content.create'), $user->can(...), etc.
        // Super-admins (role slug "admin") bypass every check.
        Gate::before(function (?User $user, string $ability) {
            if ($user === null) {
                return null;
            }

            if ($user->isAdmin() || $user->hasPermission($ability)) {
                return true;
            }

            return null;
        });

        // Public site is driven by CMS data: every public view (and the shared
        // layout, including error pages) receives the current settings and nav.
        View::composer([
            'layouts.app',
            'home', 'events', 'about', 'news', 'articles', 'blog', 'contacts',
        ], function ($view) {
            $site = app(Site::class);

            $view->with('settings', $site->settings())
                ->with('navPages', $site->navPages());
        });
    }
}
