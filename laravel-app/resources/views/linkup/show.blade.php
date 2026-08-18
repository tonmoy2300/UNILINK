@extends('layouts.app')

@section('title', $linkup->title . ' - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-2xl mx-auto px-4 space-y-6">
        <div class="card p-6">
            <div class="flex items-center space-x-3 mb-4">
                <img src="{{ $linkup->user->profile_photo_url }}" alt="{{ $linkup->user->name }}" class="w-10 h-10 rounded-full border border-ink-200">
                <div>
                    <h4 class="font-semibold text-ink-900">{{ $linkup->user->name }}</h4>
                    <span class="pill bg-brutalBlue-50 text-brutalBlue-500 border border-brutalBlue-100">{{ ucfirst(str_replace('_', ' ', $linkup->category)) }}</span>
                </div>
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
                            <div class="flex items-center space-x-3">
                                <img src="{{ $response->user->profile_photo_url }}" alt="{{ $response->user->name }}" class="w-8 h-8 rounded-full border border-ink-200">
                                <div>
                                    <p class="font-semibold text-sm">{{ $response->user->name }}</p>
                                    <p class="text-sm text-ink-600">{{ ucfirst($response->response) }}@if($response->message) — {{ $response->message }} @endif</p>
                                </div>
                            </div>
                            @if ($response->isVisibleTo(auth()->user()))
                                <x-private-thread :messages="$response->messages" :action="route('linkup.responses.reply', $response)" />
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

                @if ($myResponse && $myResponse->isVisibleTo(auth()->user()))
                    <x-private-thread :messages="$myResponse->messages" :action="route('linkup.responses.reply', $myResponse)" />
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
