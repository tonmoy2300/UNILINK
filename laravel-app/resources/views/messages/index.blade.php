@extends('layouts.app')

@section('title', 'Messages - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-2xl mx-auto px-4">
        <h1 class="page-title mb-8">Messages</h1>

        <div class="space-y-3">
            @forelse ($conversations as $conversation)
                @php
                    $other = $conversation->otherUser($viewer);
                    $last = $conversation->messages->first();
                    $unread = $conversation->unreadCountFor($viewer);
                @endphp
                <a href="{{ route('messages.show', $other) }}" class="card p-4 flex items-center gap-4 {{ $unread ? '' : 'opacity-90' }}">
                    <img src="{{ $other->profile_photo_url }}" alt="{{ $other->name }}" class="w-12 h-12 rounded-full border border-ink-200">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-semibold text-ink-900">{{ $other->name }}</p>
                            @if ($conversation->last_message_at)
                                <span class="text-xs text-ink-500 shrink-0">{{ $conversation->last_message_at->diffForHumans() }}</span>
                            @endif
                        </div>
                        <p class="text-sm text-ink-600 truncate">{{ $last->body ?? 'No messages yet' }}</p>
                    </div>
                    @if ($unread)
                        <span class="pill-accent shrink-0">{{ $unread }}</span>
                    @endif
                </a>
            @empty
                <p class="text-ink-600 text-center py-12">
                    No conversations yet. Visit a club's member list or a post to message someone.
                </p>
            @endforelse
        </div>
    </div>
</div>
@endsection
