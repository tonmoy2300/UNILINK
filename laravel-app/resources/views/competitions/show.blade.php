@extends('layouts.app')

@section('title', $competition->name . ' - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-2xl mx-auto px-4 space-y-6">
        <div class="card p-6">
            <div class="flex justify-between items-start mb-4">
                <h1 class="page-title">{{ $competition->name }}</h1>
                <div class="flex items-center gap-3">
                    @if ($competition->status !== 'open')
                        <span class="pill bg-coral-100 text-coral-700 border-2 border-ink">Closed</span>
                    @else
                        <span class="pill bg-green-100 text-green-700 border-2 border-ink">Open</span>
                    @endif
                    @can('delete', $competition)
                        <form action="{{ route('competitions.destroy', $competition) }}" method="POST" onsubmit="return confirm('Delete this competition?')">
                            @csrf @method('DELETE')
                            <button class="text-sm font-semibold text-red-600 hover:text-red-800">Delete</button>
                        </form>
                    @endcan
                </div>
            </div>
            <p class="text-ink-700 mb-4">{{ $competition->description }}</p>
            <div class="text-sm text-ink-600 space-y-1">
                <p>Organized by {{ $competition->organizer->name ?? 'UNILINK' }}</p>
                @if ($competition->date)
                    <p>Date: {{ $competition->date->format('M d, Y') }}</p>
                @endif
                <p>
                    {{ $competition->requests()->count() }}{{ $competition->max_participants ? ' / ' . $competition->max_participants : '' }} registered
                    &middot; {{ $competition->approvedRequests()->count() }} approved
                </p>
                @if ($competition->prize_pool)
                    <p>Prize: {{ $competition->prize_pool }}</p>
                @endif
            </div>

            @if ($isOrganizer && $competition->status === 'open')
                <form action="{{ route('competitions.close', $competition) }}" method="POST" class="mt-4">
                    @csrf
                    <button class="text-sm font-semibold text-red-600 hover:text-red-800">Close registration</button>
                </form>
            @endif
        </div>

        @if ($isOrganizer)
            <div class="card p-6">
                <h3 class="text-lg font-bold text-ink-900 mb-4">Applicants ({{ $requests->count() }})</h3>
                <div class="space-y-3">
                    @forelse ($requests as $req)
                        <div class="border-t border-ink-200 pt-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="font-semibold text-sm">{{ $req->user->name }}</p>
                                    @if ($req->message)
                                        <p class="text-sm text-ink-600">{{ $req->message }}</p>
                                    @endif
                                </div>
                                <span class="pill border-2 border-ink {{ match($req->status) {
                                    'approved' => 'bg-green-100 text-green-700',
                                    'rejected' => 'bg-coral-100 text-coral-700',
                                    default => 'bg-yellow-100 text-title',
                                } }}">{{ ucfirst($req->status) }}</span>
                            </div>

                            @if ($req->status === 'pending')
                                <div class="flex gap-3 mt-3">
                                    <form action="{{ route('competitions.requests.approve', [$competition, $req]) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn-green text-sm">Approve</button>
                                    </form>
                                    <form action="{{ route('competitions.requests.reject', [$competition, $req]) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn-danger text-sm">Reject</button>
                                    </form>
                                </div>
                            @endif

                            @if ($req->canMessage(auth()->user()))
                                <a href="{{ route('messages.show', $req->user) }}" class="btn-outline text-sm mt-3">Message {{ $req->user->name }}</a>
                            @endif
                        </div>
                    @empty
                        <p class="text-ink-600 text-center py-4">No applicants yet</p>
                    @endforelse
                </div>
            </div>
        @else
            <div class="card p-6">
                @if ($myRequest)
                    <p class="text-sm text-ink-600">
                        You've already applied to this competition &mdash;
                        <span class="font-semibold">{{ $myRequest->status }}</span>.
                    </p>

                    @if ($myRequest->canMessage(auth()->user()))
                        <a href="{{ route('messages.show', $competition->organizer) }}" class="btn-outline text-sm mt-2">Message {{ $competition->organizer->name }}</a>
                    @endif
                @elseif ($competition->status !== 'open')
                    <p class="text-sm text-ink-600">Registration for this competition is closed.</p>
                @else
                    <h3 class="text-lg font-bold text-ink-900 mb-4">Apply to Participate</h3>
                    <form action="{{ route('competitions.join', $competition) }}" method="POST" class="space-y-4">
                        @csrf
                        <textarea name="message" rows="2" placeholder="Optional message to the organizer..." class="field"></textarea>
                        <button type="submit" class="btn-primary">Apply</button>
                    </form>
                @endif
            </div>
        @endif

        @if ($groupChatVisible)
            <div class="card p-6 pt-2">
                <x-private-thread :messages="$groupMessages" :action="route('competitions.group.reply', $competition)" title="Group chat" subtitle="Visible to the organizer and every approved participant." />
            </div>
        @endif
    </div>
</div>
@endsection
