@php
    use App\Models\Message;
    use Illuminate\Support\Facades\Auth;

    $currentUser = Auth::user();
    $unread = Message::where('is_read', false)->count();
    $unreadNotes = $currentUser ? $currentUser->unreadNotifications()->count() : 0;

    $icons = [
        'overview' => '<path d="M3 12l9-8 9 8M5 10v10h14V10"/>',
        'notifications' => '<path d="M6 16v-5a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"/>',
        'pages' => '<path d="M6 3h9l4 4v14H6zM14 3v5h5"/>',
        'events' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'news' => '<path d="M4 5h13v14H6a2 2 0 0 1-2-2zM17 9h3v8a2 2 0 0 1-2 2M8 9h6M8 13h6"/>',
        'articles' => '<path d="M5 4h14v16H5zM9 8h6M9 12h6M9 16h3"/>',
        'blog' => '<path d="M4 20l1-5 11-11 4 4L9 19zM14 6l4 4"/>',
        'inbox' => '<path d="M3 13l3-8h12l3 8v6H3zM3 13h5l1 3h6l1-3h5"/>',
        'media' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/>',
        'users' => '<circle cx="9" cy="8" r="3.2"/><path d="M3.5 20a5.5 5.5 0 0 1 11 0M17 11.2A3 3 0 1 0 15 6M21 20a5.6 5.6 0 0 0-4-4.9"/>',
        'roles' => '<path d="M12 3l8 3.5V12c0 4.7-3.3 7.7-8 9-4.7-1.3-8-4.3-8-9V6.5z"/><path d="M9 12l2 2 4-4"/>',
        'audit' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    ];

    $groups = [
        'Manage' => [
            ['key' => 'overview', 'label' => 'Overview', 'route' => 'admin.dashboard', 'match' => 'admin.dashboard'],
            ['key' => 'notifications', 'label' => 'Notifications', 'route' => 'admin.notifications.index', 'match' => 'admin.notifications.*', 'badge' => $unreadNotes],
        ],
        'Content' => [
            ['key' => 'pages', 'label' => 'Pages', 'route' => 'admin.pages.index', 'match' => 'admin.pages.*', 'permission' => 'pages.view'],
            ['key' => 'events', 'label' => 'Events', 'route' => 'admin.events.index', 'match' => 'admin.events.*', 'permission' => 'content.view'],
            ['key' => 'news', 'label' => 'News', 'route' => 'admin.news.index', 'match' => 'admin.news.*', 'permission' => 'content.view'],
            ['key' => 'articles', 'label' => 'Articles', 'route' => 'admin.articles.index', 'match' => 'admin.articles.*', 'permission' => 'content.view'],
            ['key' => 'blog', 'label' => 'Blog', 'route' => 'admin.blog.index', 'match' => 'admin.blog.*', 'permission' => 'content.view'],
        ],
        'Site' => [
            ['key' => 'inbox', 'label' => 'Inbox', 'route' => 'admin.inbox.index', 'match' => 'admin.inbox.*', 'badge' => $unread, 'permission' => 'inbox.view'],
            ['key' => 'media', 'label' => 'Media', 'route' => 'admin.media.index', 'match' => 'admin.media.*', 'permission' => 'media.view'],
            ['key' => 'settings', 'label' => 'Settings', 'route' => 'admin.settings.index', 'match' => 'admin.settings.*', 'permission' => 'settings.view'],
        ],
        'Administration' => [
            ['key' => 'users', 'label' => 'Users', 'route' => 'admin.users.index', 'match' => 'admin.users.*', 'permission' => 'users.view'],
            ['key' => 'roles', 'label' => 'Roles', 'route' => 'admin.roles.index', 'match' => 'admin.roles.*', 'permission' => 'roles.view'],
            ['key' => 'audit', 'label' => 'Audit log', 'route' => 'admin.activity.index', 'match' => 'admin.activity.*', 'permission' => 'audit.view'],
        ],
    ];

    $visible = [];
    foreach ($groups as $groupLabel => $items) {
        $kept = array_values(array_filter($items, fn ($item) => ! isset($item['permission'])
            || ($currentUser && $currentUser->hasPermission($item['permission']))));

        if ($kept !== []) {
            $visible[$groupLabel] = $kept;
        }
    }
@endphp
<aside id="side" aria-label="Dashboard">
    <a class="brand" href="{{ route('admin.dashboard') }}">
        <img src="{{ Vite::asset('resources/images/PCM.png') }}" alt="TUCASA CMS logo">
        <span class="lb">TUCASA CMS<small>Website manager</small></span>
    </a>
    <div id="nav">
        @foreach ($visible as $groupLabel => $items)
            <div class="grp">{{ $groupLabel }}</div>
            @foreach ($items as $item)
                <a class="nl @if (request()->routeIs($item['match'])) on @endif"
                   href="{{ route($item['route']) }}"
                   data-tip="{{ $item['label'] }}"
                   aria-label="{{ $item['label'] }}"
                   title="{{ $item['label'] }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true">{!! $icons[$item['key']] !!}</svg>
                    <span class="lb">{{ $item['label'] }}</span>
                    @if (! empty($item['badge']))
                        <em>{{ $item['badge'] > 9 ? '9+' : $item['badge'] }}</em>
                    @endif
                </a>
            @endforeach
        @endforeach
    </div>
    <button class="nl" style="margin-top:auto" data-act="rail" id="railb" data-tip="Collapse menu" aria-label="Collapse or expand menu" title="Collapse or expand menu">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 17l-5-5 5-5M18 17l-5-5 5-5"/></svg>
        <span class="lb">Collapse menu</span>
    </button>
</aside>
