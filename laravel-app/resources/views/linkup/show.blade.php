@extends('layouts.app')

@section('title', $linkup->title . ' - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-2xl mx-auto px-4 space-y-6">
        <div class="card p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center space-x-3">
                    <img src="{{ $linkup->user->profile_photo_url }}" alt="{{ $linkup->user->name }}" class="w-10 h-10 rounded-full border border-ink-200">
                    <div>
                        <h4 class="font-semibold text-ink-900">{{ $linkup->user->name }}</h4>
                        <span class="pill bg-green-100 text-green-700 border-2 border-ink">{{ ucfirst(str_replace('_', ' ', $linkup->category)) }}</span>
                    </div>
                </div>
                @if ($isOwner || auth()->user()->isAdmin())
                    <div class="flex items-center gap-3">
                        @unless ($isOwner)
                            <form action="{{ route('reports.store') }}" method="POST" onsubmit="this.reason.value = prompt('Why are you flagging this LinkUp post?') || ''; return this.reason.value !== '';">
                                @csrf
                                <input type="hidden" name="reportable_type" value="linkup">
                                <input type="hidden" name="reportable_id" value="{{ $linkup->id }}">
                                <input type="hidden" name="reason" value="">
                                <button type="submit" class="text-sm font-semibold text-ink-600 hover:text-ink-800">Flag</button>
                            </form>
                        @endunless
                        <form action="{{ route('linkup.destroy', $linkup) }}" method="POST" onsubmit="return confirm('Delete this LinkUp post?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-sm font-semibold text-red-600 hover:text-red-800">Delete</button>
                        </form>
                    </div>
                @endif
            </div>
            <h1 class="text-2xl font-display font-extrabold tracking-tight text-ink-900 mb-2">{{ $linkup->title }}</h1>
            <p class="text-ink-700 mb-4">{{ $linkup->description }}</p>
            <div class="text-sm text-ink-600 space-y-1">
                <p>Location: {{ $linkup->location ?? 'Not specified' }}</p>
                @if ($linkup->starts_at)
                    <p>Date: {{ $linkup->starts_at->format('M d, Y g:i A') }}</p>
                @endif
                <p>Status: <span class="font-semibold">{{ ucfirst($linkup->status) }}</span></p>
            </div>

            @if ($isOwner && $linkup->status === 'open')
                <form action="{{ route('linkup.close', $linkup) }}" method="POST" class="mt-4">
                    @csrf
                    <button class="text-sm font-semibold text-red-600 hover:text-red-800">Close this request</button>
                </form>
            @endif
        </div>

        @if ($isOwner)
            <div class="card p-6">
                <h3 class="text-lg font-display font-extrabold tracking-tight text-ink-900 mb-4">Responses</h3>
                <div class="space-y-4">
                    @forelse ($linkup->responses as $response)
                        <div class="border-t border-ink-200 pt-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <img src="{{ $response->user->profile_photo_url }}" alt="{{ $response->user->name }}" class="w-8 h-8 rounded-full border border-ink-200">
                                    <div>
                                        <p class="font-semibold text-sm">{{ $response->user->name }}</p>
                                        <p class="text-sm text-ink-600">{{ ucfirst($response->response) }}@if($response->message) &mdash; {{ $response->message }} @endif</p>
                                    </div>
                                </div>
                                <span class="pill border-2 border-ink {{ match($response->status) {
                                    'approved' => 'bg-green-100 text-green-700',
                                    'rejected' => 'bg-coral-100 text-coral-700',
                                    default => 'bg-yellow-100 text-title',
                                } }}">{{ ucfirst($response->status) }}</span>
                            </div>

                            @if ($response->status === 'pending' && $response->response === 'interested')
                                <div class="flex gap-3 mt-3">
                                    <form action="{{ route('linkup.responses.approve', [$linkup, $response]) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn-green text-sm">Approve</button>
                                    </form>
                                    <form action="{{ route('linkup.responses.reject', [$linkup, $response]) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn-danger text-sm">Reject</button>
                                    </form>
                                </div>
                            @endif

                            @if ($response->canMessage(auth()->user()))
                                <a href="{{ route('messages.show', $response->user) }}" class="btn-outline text-sm mt-3">Message {{ $response->user->name }}</a>
                            @endif
                        </div>
                    @empty
                        <p class="text-ink-600 text-center py-4">No responses yet</p>
                    @endforelse
                </div>
            </div>
        @elseif ($linkup->status === 'open')
            <div class="card p-6">
                <h3 class="text-lg font-display font-extrabold tracking-tight text-ink-900 mb-4">Respond to this request</h3>
                <form action="{{ route('linkup.respond', $linkup) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="flex gap-3">
                        <label class="flex items-center gap-2">
                            <input type="radio" name="response" value="interested" {{ old('response', $myResponse->response ?? '') === 'interested' ? 'checked' : '' }} required>
                            Interested
                        </label>
                        <label class="flex items-center gap-2">
                            <input type="radio" name="response" value="skip" {{ old('response', $myResponse->response ?? '') === 'skip' ? 'checked' : '' }}>
                            Not this time
                        </label>
                    </div>
                    <textarea name="message" rows="2" placeholder="Optional message..." class="field w-full">{{ old('message', $myResponse->message ?? '') }}</textarea>
                    <button type="submit" class="btn-primary">
                        {{ $myResponse ? 'Update Response' : 'Send Response' }}
                    </button>
                </form>

                @if ($myResponse)
                    <p class="text-sm text-ink-600 mt-4">
                        Your response is
                        <span class="font-semibold">{{ $myResponse->status }}</span>.
                        @if ($myResponse->status === 'pending')
                            The organizer hasn't reviewed it yet.
                        @endif
                    </p>

                    @if ($myResponse->canMessage(auth()->user()))
                        <a href="{{ route('messages.show', $linkup->user) }}" class="btn-outline text-sm mt-2">Message {{ $linkup->user->name }}</a>
                    @endif
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
