@extends('layouts.app')

@section('title', $bloodRequest->blood_group . ' Blood Request - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-2xl mx-auto px-4 space-y-6">
        <div class="card p-6 border-l-4 border-l-brutalPink">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h1 class="text-3xl font-display font-extrabold uppercase tracking-tight text-brutalPink">{{ $bloodRequest->blood_group }}</h1>
                    <p class="text-sm text-ink-600">Requested by {{ $bloodRequest->requester->name }}</p>
                </div>
                <span class="pill {{ $bloodRequest->urgency === 'Critical' ? 'bg-red-500 text-white' : ($bloodRequest->urgency === 'High' ? 'bg-brutalPink text-white' : 'bg-brass-400 text-ink-900') }}">
                    {{ $bloodRequest->urgency }} Need
                </span>
            </div>
            <p class="text-ink-700 mb-4">{{ $bloodRequest->reason }}</p>
            <p class="text-sm text-ink-600">Status: <span class="font-semibold">{{ ucfirst($bloodRequest->status) }}</span></p>

            @if ($isOwner && $bloodRequest->status === 'open')
                <form action="{{ route('blood.close', $bloodRequest) }}" method="POST" class="mt-4">
                    @csrf
                    <button class="text-sm font-bold uppercase text-red-600 hover:text-red-800">Close this request</button>
                </form>
            @endif
        </div>

        <div class="rounded-none border-2 border-ink-900 bg-brass-50 p-4 text-sm text-ink-700">
            <strong>Privacy protection:</strong> Contact details are only shared once both the donor and requester explicitly consent.
        </div>

        @if ($isOwner)
            <div class="card p-6">
                <h3 class="text-lg font-display font-extrabold uppercase tracking-tight text-ink-900 mb-4">Donor Responses</h3>
                <div class="space-y-4">
                    @forelse ($bloodRequest->responses as $response)
                        <div class="border-t-2 border-ink-900 pt-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <img src="{{ $response->donor->profile_photo_url }}" class="w-8 h-8 rounded-full border-2 border-ink-900">
                                    <div>
                                        <p class="font-semibold text-sm">{{ $response->donor->name }}</p>
                                        @if ($response->message)
                                            <p class="text-sm text-ink-600">{{ $response->message }}</p>
                                        @endif
                                    </div>
                                </div>
                                @if ($response->contactIsRevealed())
                                    <span class="pill bg-brass-400 text-ink-900">Contact Shared</span>
                                @elseif ($response->requester_consent)
                                    <span class="pill bg-brutalBlue text-white">Waiting on donor</span>
                                @else
                                    <form action="{{ route('blood.consent', $response) }}" method="POST">
                                        @csrf
                                        <button class="text-xs font-bold uppercase bg-ink-900 text-white border-2 border-ink-900 px-3 py-1 rounded-none hover:bg-ink-700">
                                            Agree to Share Contact
                                        </button>
                                    </form>
                                @endif
                            </div>

                            @if ($response->contactIsRevealed())
                                <div class="mt-3 ml-11 text-sm bg-brass-50 border-2 border-ink-900 rounded-none p-3">
                                    <p><strong>Email:</strong> {{ $response->donor->email }}</p>
                                    @if ($response->donor->phone)
                                        <p><strong>Phone:</strong> {{ $response->donor->phone }}</p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-ink-600 text-center py-4">No donor responses yet</p>
                    @endforelse
                </div>
            </div>
        @elseif ($bloodRequest->status === 'open')
            <div class="card p-6">
                <h3 class="text-lg font-display font-extrabold uppercase tracking-tight text-ink-900 mb-4">Offer to Help</h3>

                @if ($myResponse)
                    <p class="text-sm text-ink-600 mb-3">You've already offered to help with this request.</p>
                    @if ($myResponse->contactIsRevealed())
                        <div class="text-sm bg-brass-50 border-2 border-ink-900 rounded-none p-3">
                            <p><strong>Requester email:</strong> {{ $bloodRequest->requester->email }}</p>
                            @if ($bloodRequest->requester->phone)
                                <p><strong>Requester phone:</strong> {{ $bloodRequest->requester->phone }}</p>
                            @endif
                        </div>
                    @elseif ($myResponse->donor_consent)
                        <p class="text-sm text-brutalBlue font-semibold">Waiting for the requester to agree to share contact details.</p>
                    @else
                        <form action="{{ route('blood.consent', $myResponse) }}" method="POST">
                            @csrf
                            <button class="text-sm font-bold uppercase bg-ink-900 text-white border-2 border-ink-900 px-4 py-2 rounded-none hover:bg-ink-700">
                                Agree to Share My Contact
                            </button>
                        </form>
                    @endif
                @else
                    <form action="{{ route('blood.respond', $bloodRequest) }}" method="POST" class="space-y-4">
                        @csrf
                        <textarea name="message" rows="2" placeholder="Optional message to the requester..." class="w-full px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-red-500 focus:border-red-500"></textarea>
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
