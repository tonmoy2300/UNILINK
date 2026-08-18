@extends('layouts.app')

@section('title', $bloodRequest->blood_group . ' Blood Request - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-2xl mx-auto px-4 space-y-6">
        <div class="card p-6 border-l-4 border-l-coral-400">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h1 class="text-3xl font-display font-extrabold tracking-tight text-coral-400">{{ $bloodRequest->blood_group }}</h1>
                    <p class="text-sm text-ink-600">Requested by {{ $bloodRequest->requester->name }}</p>
                </div>
                <span class="pill {{ $bloodRequest->urgency === 'Critical' ? 'bg-coral-100 text-coral-700 border-2 border-ink' : ($bloodRequest->urgency === 'High' ? 'bg-pink-100 text-coral-700 border-2 border-ink' : 'bg-blue-100 text-blue-700 border-2 border-ink') }}">
                    {{ $bloodRequest->urgency }} Need
                </span>
            </div>
            <p class="text-ink-700 mb-4">{{ $bloodRequest->reason }}</p>
            <p class="text-sm text-ink-600">Status: <span class="font-semibold">{{ ucfirst($bloodRequest->status) }}</span></p>

            @if ($isOwner && $bloodRequest->status === 'open')
                <form action="{{ route('blood.close', $bloodRequest) }}" method="POST" class="mt-4">
                    @csrf
                    <button class="text-sm font-semibold text-red-600 hover:text-red-800">Close this request</button>
                </form>
            @endif
        </div>

        <div class="rounded-xl border border-ink-200 bg-blue-50 p-4 text-sm text-ink-700">
            <strong>Privacy protection:</strong> Contact details are only shared once both the donor and requester explicitly consent.
        </div>

        @if ($isOwner)
            <div class="card p-6">
                <h3 class="text-lg font-display font-extrabold tracking-tight text-ink-900 mb-4">Donor Responses</h3>
                <div class="space-y-4">
                    @forelse ($bloodRequest->responses as $response)
                        <div class="border-t border-ink-200 pt-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <img src="{{ $response->donor->profile_photo_url }}" class="w-8 h-8 rounded-full border border-ink-200">
                                    <div>
                                        <p class="font-semibold text-sm">{{ $response->donor->name }}</p>
                                        @if ($response->message)
                                            <p class="text-sm text-ink-600">{{ $response->message }}</p>
                                        @endif
                                    </div>
                                </div>
                                <span class="pill border-2 border-ink {{ match($response->status) {
                                    'accepted' => 'bg-green-100 text-green-700',
                                    'declined' => 'bg-coral-100 text-coral-700',
                                    default => 'bg-yellow-100 text-title',
                                } }}">{{ ucfirst($response->status) }}</span>
                            </div>

                            @if ($response->status === 'pending')
                                <div class="flex gap-3 mt-3">
                                    <form action="{{ route('blood.responses.accept', [$bloodRequest, $response]) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn-green text-sm">Accept</button>
                                    </form>
                                    <form action="{{ route('blood.responses.decline', [$bloodRequest, $response]) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn-danger text-sm">Decline</button>
                                    </form>
                                </div>
                            @endif

                            @if ($response->status === 'accepted')
                                <div class="mt-3">
                                    @if ($response->contactIsRevealed())
                                        <span class="pill bg-blue-100 text-blue-700 border-2 border-ink">Contact Shared</span>
                                    @elseif ($response->requester_consent)
                                        <span class="pill bg-green-100 text-green-700 border-2 border-ink">Waiting on donor</span>
                                    @else
                                        <form action="{{ route('blood.consent', $response) }}" method="POST">
                                            @csrf
                                            <button class="btn-outline text-xs px-3 py-1">
                                                Agree to Share Contact
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif

                            @if ($response->contactIsRevealed())
                                <div class="mt-3 ml-11 text-sm bg-blue-50 border border-ink-200 rounded-xl p-3">
                                    <p><strong>Email:</strong> {{ $response->donor->email }}</p>
                                    @if ($response->donor->phone)
                                        <p><strong>Phone:</strong> {{ $response->donor->phone }}</p>
                                    @endif
                                </div>
                            @endif

                            @if ($response->canMessage(auth()->user()))
                                <a href="{{ route('messages.show', $response->donor) }}" class="btn-outline text-sm mt-3">Message {{ $response->donor->name }}</a>
                            @endif
                        </div>
                    @empty
                        <p class="text-ink-600 text-center py-4">No donor responses yet</p>
                    @endforelse
                </div>
            </div>
        @elseif ($bloodRequest->status === 'open')
            <div class="card p-6">
                <h3 class="text-lg font-display font-extrabold tracking-tight text-ink-900 mb-4">Offer to Help</h3>

                @if ($myResponse)
                    <p class="text-sm text-ink-600 mb-3">
                        You've already offered to help with this request &mdash;
                        <span class="font-semibold">{{ $myResponse->status }}</span>.
                    </p>

                    @if ($myResponse->status === 'accepted')
                        @if ($myResponse->contactIsRevealed())
                            <div class="text-sm bg-blue-50 border border-ink-200 rounded-xl p-3">
                                <p><strong>Requester email:</strong> {{ $bloodRequest->requester->email }}</p>
                                @if ($bloodRequest->requester->phone)
                                    <p><strong>Requester phone:</strong> {{ $bloodRequest->requester->phone }}</p>
                                @endif
                            </div>
                        @elseif ($myResponse->donor_consent)
                            <p class="text-sm text-green-500 font-semibold">Waiting for the requester to agree to share contact details.</p>
                        @else
                            <form action="{{ route('blood.consent', $myResponse) }}" method="POST">
                                @csrf
                                <button class="btn-outline">
                                    Agree to Share My Contact
                                </button>
                            </form>
                        @endif
                    @endif

                    @if ($myResponse->canMessage(auth()->user()))
                        <a href="{{ route('messages.show', $bloodRequest->requester) }}" class="btn-outline text-sm mt-2">Message {{ $bloodRequest->requester->name }}</a>
                    @endif
                @else
                    <form action="{{ route('blood.respond', $bloodRequest) }}" method="POST" class="space-y-4">
                        @csrf
                        <textarea name="message" rows="2" placeholder="Optional message to the requester..." class="field"></textarea>
                        <button type="submit" class="btn-danger">
                            I Can Help
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
