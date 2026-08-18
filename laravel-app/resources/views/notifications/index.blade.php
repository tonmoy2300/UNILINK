@extends('layouts.app')

@section('title', 'Notifications - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-2xl mx-auto px-4">
        <div class="flex justify-between items-center mb-8">
            <h1 class="page-title">Notifications</h1>
            <form action="{{ route('notifications.readAll') }}" method="POST">
                @csrf
                <button type="submit" class="text-sm font-semibold text-ink-700 hover:text-ink-900">Mark all as read</button>
            </form>
        </div>

        <div class="space-y-3">
            @forelse ($notifications as $notification)
                <div class="card p-4 flex justify-between items-start {{ $notification->read_at ? 'opacity-60' : '' }}">
                    <div>
                        <div class="flex items-center gap-2">
                            @unless ($notification->read_at)
                                <span class="pill-accent">New</span>
                            @endunless
                            @php
                                // Older notifications may have stored a full absolute URL
                                // (baked in with whatever host/port was active at creation
                                // time). Only keep the path+query so the link always resolves
                                // against the site's current host instead of a stale one.
                                $notificationUrl = $notification->data['url'] ?? null;
                                $notificationPath = $notificationUrl
                                    ? (parse_url($notificationUrl, PHP_URL_PATH) ?? '') . (($q = parse_url($notificationUrl, PHP_URL_QUERY)) ? "?{$q}" : '')
                                    : '#';
                            @endphp
                            <a href="{{ $notificationPath ?: '#' }}" class="text-ink-900 hover:text-ink-700">
                                {{ $notification->data['message'] ?? 'Notification' }}
                            </a>
                        </div>
                        <p class="text-xs text-ink-600 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                    </div>
                    @unless ($notification->read_at)
                        <form action="{{ route('notifications.read', $notification->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="pill pill-brand">Mark read</button>
                        </form>
                    @endunless
                </div>
            @empty
                <p class="text-ink-600 text-center py-12">No notifications yet</p>
            @endforelse
        </div>

        <div class="mt-8">
            {{ $notifications->links() }}
        </div>
    </div>
</div>
@endsection
