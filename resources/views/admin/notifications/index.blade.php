@extends('layouts.admin')

@section('title', 'Notifications – TUCASA CMS')

@section('content')
<div class="sum">
    <div class="chip"><b>{{ $notifications->total() }}</b><small>Total</small></div>
    <div class="chip"><b>{{ $unread }}</b><small>Unread</small></div>
</div>

<div class="tb">
    <span style="color:var(--muted)">Alerts about account and system activity that concern you.</span>
    @if ($unread)
        <form method="post" action="{{ route('admin.notifications.markAllRead') }}">
            @csrf
            <button class="btn bp" type="submit">Mark all read</button>
        </form>
    @endif
</div>

@if ($notifications->isNotEmpty())
    <div class="nlist">
        @foreach ($notifications as $note)
            @php($data = $note->data)
            <div class="ni2 {{ $note->read_at ? 'read' : 'unread' }}">
                <span class="dot" aria-hidden="true"></span>
                <div class="nbody">
                    <b>{{ $data['title'] ?? 'Notification' }}</b>
                    @if (! empty($data['body']))<small>{{ $data['body'] }}</small>@endif
                    <small>{{ $note->created_at->diffForHumans() }}</small>
                </div>
                <div class="nacts">
                    @if (! empty($data['url']))
                        <a class="btn bo bs" href="{{ $data['url'] }}">Open</a>
                    @endif
                    @unless ($note->read_at)
                        <form class="inl" method="post" action="{{ route('admin.notifications.markRead', $note) }}">
                            @csrf
                            <button class="btn bo bs" type="submit">Mark read</button>
                        </form>
                    @endunless
                    <form class="inl" method="post" action="{{ route('admin.notifications.destroy', $note) }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn bo bs" type="submit" data-confirm="Confirm">Delete</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    @include('admin.partials.pagination', ['paginator' => $notifications])
@else
    <div class="card empty">You have no notifications.</div>
@endif
@endsection
