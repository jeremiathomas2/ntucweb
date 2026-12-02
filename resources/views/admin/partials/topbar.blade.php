@php
    use App\Models\ActivityLog;
    use App\Models\Content;
    use App\Models\Message;
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Str;

    $user = Auth::user();
    $userName = $user?->name ?? 'Administrator';
    $initials = Str::upper(Str::of($userName)->explode(' ')->filter()->map(fn ($part) => Str::substr($part, 0, 1))->take(2)->implode('')) ?: 'AD';

    $roleName = $user?->role?->name ?? 'Administrator';

    $unreadMessages = Message::where('is_read', false)->latest('id')->take(3)->get();
    $unreadCount = Message::where('is_read', false)->count();

    $draftCount = 0;
    foreach (Content::TYPES as $type => $meta) {
        $draftCount += Content::ofType($type)->where('status', 'draft')->count();
    }

    $notifications = $user?->notifications()->latest()->take(3)->get() ?? collect();
    $notifyCount = $user?->unreadNotifications()->count() ?? 0;

    $activity = ActivityLog::latest('id')->take(3)->get();
    $badge = $unreadCount + $notifyCount;
@endphp
<div class="top">
    <button class="ib burger" data-act="menu" aria-label="Toggle menu">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>
    <h1 id="ttl">{{ $pageTitle ?? 'Overview' }}</h1>

    <div class="sr" id="sr">
        <button class="ib sbtn" data-act="sopen" aria-label="Search">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
        </button>
        <div class="sbox">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
            <input id="gs" type="search" placeholder="Search content, pages, messages" autocomplete="off" aria-label="Search the dashboard">
            <kbd>/</kbd>
            <button class="ib sx" data-act="sclose" aria-label="Close search">&#10005;</button>
            <div class="res" id="res" hidden></div>
        </div>
    </div>

    <div class="tr">
        <a class="btn bo vs" href="{{ route('home') }}" target="_blank" rel="noopener">View site</a>

        <button class="ib" data-act="theme" id="themeb" aria-label="Toggle light or dark theme" title="Toggle light or dark theme">
            <svg class="ic-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            <svg class="ic-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
        </button>

        <div class="dd">
            <button class="ib" data-act="bell" id="bellb" aria-label="Notifications, {{ $badge }} new" aria-haspopup="true" aria-expanded="false">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 16v-5a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"/></svg>
                <span class="bdg" id="bdg" @if (! $badge) hidden @endif>{{ $badge > 9 ? '9+' : $badge }}</span>
            </button>
            <div class="pop" id="np" hidden>
                <div class="ph">
                    Notifications
                    @if ($notifyCount)
                        <form method="post" action="{{ route('admin.notifications.markAllRead') }}">
                            @csrf
                            <button class="btn bo bs" type="submit">Mark all read</button>
                        </form>
                    @elseif ($unreadCount)
                        <form method="post" action="{{ route('admin.inbox.markAllRead') }}">
                            @csrf
                            <button class="btn bo bs" type="submit">Mark all read</button>
                        </form>
                    @endif
                </div>
                <div style="max-height:60vh;overflow:auto">
                    @foreach ($notifications as $note)
                        <form method="post" action="{{ route('admin.notifications.markRead', $note->id) }}">
                            @csrf
                            <button class="ni" type="submit">
                                <i class="{{ $note->read_at ? '' : 'r' }}"></i>
                                <div>
                                    <b>{{ $note->data['title'] ?? 'Notification' }}</b>
                                    <small>{{ \Illuminate\Support\Str::limit($note->data['body'] ?? '', 60) }}</small>
                                </div>
                            </button>
                        </form>
                    @endforeach
                    @foreach ($unreadMessages as $message)
                        <a class="ni" href="{{ route('admin.inbox.index') }}">
                            <i class="r"></i>
                            <div>
                                <b>Message from {{ $message->name }}</b>
                                <small>{{ \Illuminate\Support\Str::limit($message->body, 60) }}</small>
                            </div>
                        </a>
                    @endforeach
                    @if ($draftCount)
                        <a class="ni" href="{{ route('admin.news.index') }}">
                            <i class="p"></i>
                            <div>
                                <b>{{ $draftCount }} draft{{ $draftCount > 1 ? 's' : '' }} waiting to publish</b>
                                <small>Review and publish when ready</small>
                            </div>
                        </a>
                    @endif
                    @foreach ($activity as $entry)
                        <div class="ni">
                            <i></i>
                            <div>
                                <b>{{ $entry->message }}</b>
                                <small>{{ $entry->created_at->isoFormat('MMM D, YYYY HH:mm') }}</small>
                            </div>
                        </div>
                    @endforeach
                    @if (! $badge && ! $draftCount && $activity->isEmpty())
                        <div class="empty" style="padding:1.4rem">You are all caught up.</div>
                    @endif
                </div>
                <div class="ph" style="border-top:1px solid var(--line);border-bottom:0">
                    <a class="btn bo bs" href="{{ route('admin.notifications.index') }}">View all notifications</a>
                </div>
            </div>
        </div>

        <div class="dd">
            <button class="pf" data-act="prof" id="pfb" aria-label="Profile menu" aria-haspopup="true" aria-expanded="false">
                <span class="av">{{ $initials }}</span>
                <span class="pn"><b>{{ $userName }}</b><small>{{ $roleName }}</small></span>
                <svg class="ch" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
            </button>
            <div class="pop" id="pp" hidden>
                <div class="pi">
                    <span class="av">{{ $initials }}</span>
                    <div><b>{{ $userName }}</b><br><small style="color:var(--muted)">{{ $user?->email }}</small></div>
                </div>
                <hr>
                <a class="ni mi" href="{{ route('admin.profile.edit') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.4"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>
                    My profile
                </a>
                <a class="ni mi" href="{{ route('admin.settings.index') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/></svg>
                    Site settings
                </a>
                <a class="ni mi" href="{{ route('home') }}" target="_blank" rel="noopener">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>
                    View website
                </a>
                <hr>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="ni mi" type="submit">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                        Sign out
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
