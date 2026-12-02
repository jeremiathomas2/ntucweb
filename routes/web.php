<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InboxController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\PublicController;
use App\Models\Content;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public site (rendered from CMS data)
|--------------------------------------------------------------------------
*/
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/events', [PublicController::class, 'events'])->name('events');
Route::get('/about', [PublicController::class, 'about'])->name('about');
Route::get('/news', [PublicController::class, 'news'])->name('news');
Route::get('/articles', [PublicController::class, 'articles'])->name('articles');
Route::get('/blog', [PublicController::class, 'blog'])->name('blog');
Route::get('/contacts', [PublicController::class, 'contacts'])->name('contacts');
Route::post('/contacts', [PublicController::class, 'contactSubmit'])
    ->middleware('throttle:6,1')->name('contacts.store');

/*
|--------------------------------------------------------------------------
| Admin authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('admin/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('admin/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:6,1')->name('login.store');

    Route::get('admin/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('admin/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')->name('password.email');

    Route::get('admin/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('admin/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::post('admin/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Admin CMS dashboard
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'active'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('search', [SearchController::class, 'index'])->name('search');

    // Dashboard analytics (aggregated JSON + filtered CSV export).
    Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('analytics/export', [AnalyticsController::class, 'export'])->name('analytics.export');

    // In-app notifications (available to every signed-in user).
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.markAllRead');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.markRead');
    Route::delete('notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    // Own profile (self-service for every signed-in user; no permission gate).
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Content modules: Events, News, Articles, Blog.
    foreach (Content::TYPES as $type => $meta) {
        Route::prefix($meta['segment'])->name($meta['segment'].'.')->group(function () use ($type) {
            Route::get('/', [ContentController::class, 'index'])->defaults('type', $type)->middleware('permission:content.view')->name('index');
            Route::get('export', [ContentController::class, 'export'])->defaults('type', $type)->middleware('permission:content.view')->name('export');
            Route::post('/', [ContentController::class, 'store'])->defaults('type', $type)->middleware('permission:content.create')->name('store');
            Route::post('bulk', [ContentController::class, 'bulk'])->defaults('type', $type)->middleware('permission:content.update')->name('bulk');
            Route::get('{id}/edit', [ContentController::class, 'edit'])->defaults('type', $type)->whereNumber('id')->middleware('permission:content.view')->name('edit');
            Route::put('{id}', [ContentController::class, 'update'])->defaults('type', $type)->whereNumber('id')->middleware('permission:content.update')->name('update');
            Route::delete('{id}', [ContentController::class, 'destroy'])->defaults('type', $type)->whereNumber('id')->middleware('permission:content.delete')->name('destroy');
            Route::post('{id}/toggle', [ContentController::class, 'toggle'])->defaults('type', $type)->whereNumber('id')->middleware('permission:content.publish')->name('toggle');
        });
    }

    // Pages and menu.
    Route::get('pages', [PageController::class, 'index'])->middleware('permission:pages.view')->name('pages.index');
    Route::post('pages/{page}/status', [PageController::class, 'toggleStatus'])->middleware('permission:pages.manage')->name('pages.toggleStatus');
    Route::post('pages/{page}/nav', [PageController::class, 'toggleNav'])->middleware('permission:pages.manage')->name('pages.toggleNav');
    Route::post('pages/{page}/move/{dir}', [PageController::class, 'move'])->whereIn('dir', ['up', 'down'])->middleware('permission:pages.manage')->name('pages.move');

    // Inbox.
    Route::get('inbox', [InboxController::class, 'index'])->middleware('permission:inbox.view')->name('inbox.index');
    Route::post('inbox/read-all', [InboxController::class, 'markAllRead'])->middleware('permission:inbox.view')->name('inbox.markAllRead');
    Route::post('inbox/{message}/read', [InboxController::class, 'toggleRead'])->middleware('permission:inbox.view')->name('inbox.toggleRead');
    Route::delete('inbox/{message}', [InboxController::class, 'destroy'])->middleware('permission:inbox.manage')->name('inbox.destroy');

    // Media library.
    Route::get('media', [MediaController::class, 'index'])->middleware('permission:media.view')->name('media.index');
    Route::post('media', [MediaController::class, 'store'])->middleware('permission:media.upload')->name('media.store');
    Route::delete('media/{media}', [MediaController::class, 'destroy'])->middleware('permission:media.delete')->name('media.destroy');

    // Site settings.
    Route::get('settings', [SettingController::class, 'index'])->middleware('permission:settings.view')->name('settings.index');
    Route::get('settings/export', [SettingController::class, 'export'])->middleware('permission:settings.view')->name('settings.export');
    Route::put('settings', [SettingController::class, 'update'])->middleware('permission:settings.manage')->name('settings.update');
    Route::post('settings/reset', [SettingController::class, 'reset'])->middleware('permission:settings.manage')->name('settings.reset');

    // User management.
    Route::get('users', [UserController::class, 'index'])->middleware('permission:users.view')->name('users.index');
    Route::get('users/create', [UserController::class, 'create'])->middleware('permission:users.create')->name('users.create');
    Route::post('users', [UserController::class, 'store'])->middleware('permission:users.create')->name('users.store');
    Route::post('users/bulk', [UserController::class, 'bulk'])->middleware('permission:users.update')->name('users.bulk');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->middleware('permission:users.update')->name('users.edit');
    Route::put('users/{user}', [UserController::class, 'update'])->middleware('permission:users.update')->name('users.update');
    Route::post('users/{user}/toggle', [UserController::class, 'toggle'])->middleware('permission:users.update')->name('users.toggle');
    Route::delete('users/{user}', [UserController::class, 'destroy'])->middleware('permission:users.delete')->name('users.destroy');

    // Roles and permissions.
    Route::get('roles', [RoleController::class, 'index'])->middleware('permission:roles.view')->name('roles.index');
    Route::get('roles/create', [RoleController::class, 'create'])->middleware('permission:roles.manage')->name('roles.create');
    Route::post('roles', [RoleController::class, 'store'])->middleware('permission:roles.manage')->name('roles.store');
    Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->middleware('permission:roles.manage')->name('roles.edit');
    Route::put('roles/{role}', [RoleController::class, 'update'])->middleware('permission:roles.manage')->name('roles.update');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('permission:roles.manage')->name('roles.destroy');

    // Audit log (append-only).
    Route::get('activity', [AuditLogController::class, 'index'])->middleware('permission:audit.view')->name('activity.index');
    Route::get('activity/export', [AuditLogController::class, 'export'])->middleware('permission:audit.view')->name('activity.export');
});
