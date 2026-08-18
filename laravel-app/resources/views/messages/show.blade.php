@extends('layouts.app')

@section('title', $otherUser->name . ' - Messages - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-2xl mx-auto px-4">
        <a href="{{ route('messages.index') }}" class="text-sm font-semibold text-ink-600 hover:text-ink-800">&larr; All messages</a>

        <div class="card p-6 mt-4">
            <div class="flex items-center gap-3 mb-6 pb-4 border-b border-ink-200">
                <img src="{{ $otherUser->profile_photo_url }}" alt="{{ $otherUser->name }}" class="w-10 h-10 rounded-full border border-ink-200">
                <div>
                    <h1 class="font-display font-extrabold text-lg text-ink-900">{{ $otherUser->name }}</h1>
                    <p class="text-xs text-ink-500">{{ '@' . $otherUser->username }}</p>
                </div>
            </div>

            <div class="space-y-2 max-h-[28rem] overflow-y-auto mb-4">
                @forelse ($messages as $message)
                    <div class="rounded-xl px-3 py-2 text-sm {{ $message->sender_id === auth()->id() ? 'bg-yellow-100 text-title ml-8' : 'bg-ink-50 text-ink-800 mr-8' }}">
                        <p class="font-semibold text-xs text-ink-500 mb-0.5">{{ $message->sender->name }} &middot; {{ $message->created_at->diffForHumans() }}</p>
                        <p>{{ $message->body }}</p>
                    </div>
                @empty
                    <p class="text-sm text-ink-500 italic text-center py-8">
                        Say hello to {{ $otherUser->name }} to start the conversation.
                    </p>
                @endforelse
            </div>

            <form action="{{ route('messages.store', $otherUser) }}" method="POST" class="flex gap-2">
                @csrf
                <input type="text" name="body" maxlength="1000" required placeholder="Write a message..." class="field flex-1 px-3 py-2 text-sm">
                <button type="submit" class="btn-primary text-sm">Send</button>
            </form>
        </div>
    </div>
</div>
@endsection
