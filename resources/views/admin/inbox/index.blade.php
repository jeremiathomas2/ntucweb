@extends('layouts.admin')

@section('title', 'Inbox – TUCASA CMS')

@section('content')
@php($unread = $messages->where('is_read', false)->count())

@if ($messages->isNotEmpty())
    <div class="tb">
        <span style="color:var(--muted)">{{ $unread }} unread of {{ $messages->count() }} message{{ $messages->count() === 1 ? '' : 's' }}.</span>
        @if ($unread)
            <form method="post" action="{{ route('admin.inbox.markAllRead') }}">
                @csrf
                <button class="btn bp" type="submit">Mark all read</button>
            </form>
        @endif
    </div>

    @foreach ($messages as $message)
        <div class="card msg {{ $message->is_read ? '' : 'new' }}">
            <div>
                <b>{{ $message->name }}</b>
                <small style="color:var(--muted)">{{ $message->email }} · {{ $message->created_at->isoFormat('MMM D, YYYY') }}</small>
            </div>
            <p style="margin:0">{{ $message->body }}</p>
            <div class="ra" style="justify-content:flex-start">
                <form class="inl" method="post" action="{{ route('admin.inbox.toggleRead', $message) }}">
                    @csrf
                    <button class="btn bo bs" type="submit">{{ $message->is_read ? 'Mark unread' : 'Mark read' }}</button>
                </form>
                <form class="inl" method="post" action="{{ route('admin.inbox.destroy', $message) }}">
                    @csrf
                    @method('DELETE')
                    <button class="btn bo bs" type="submit" data-confirm="Confirm delete">Delete</button>
                </form>
            </div>
        </div>
    @endforeach
@else
    <div class="card empty">No messages. New contact-form messages will appear here.</div>
@endif
@endsection
