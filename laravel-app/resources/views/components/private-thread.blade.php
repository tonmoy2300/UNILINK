@props(['messages', 'action', 'title' => 'Private messages', 'subtitle' => 'Only visible to the two of you.'])

<div class="mt-4 border-t border-ink-200 pt-4">
    <p class="text-sm font-display font-semibold text-title mb-2">{{ $title }}</p>
    <p class="text-xs text-ink-500 mb-3">{{ $subtitle }}</p>
    <div class="space-y-2 max-h-56 overflow-y-auto mb-3">
        @forelse ($messages as $message)
            <div class="rounded-xl px-3 py-2 text-sm {{ $message->sender_id === auth()->id() ? 'bg-yellow-100 text-title ml-8' : 'bg-ink-50 text-ink-800 mr-8' }}">
                <p class="font-semibold text-xs text-ink-500 mb-0.5">{{ $message->sender->name }} &middot; {{ $message->created_at->diffForHumans() }}</p>
                <p>{{ $message->body }}</p>
            </div>
        @empty
            <p class="text-xs text-ink-500 italic">No messages yet.</p>
        @endforelse
    </div>
    <form action="{{ $action }}" method="POST" class="flex gap-2">
        @csrf
        <input type="text" name="body" maxlength="1000" required placeholder="Write a private reply..." class="field flex-1 px-3 py-2 text-sm">
        <button type="submit" class="btn-primary text-sm">Send</button>
    </form>
</div>
