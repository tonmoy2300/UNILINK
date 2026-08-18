@extends('layouts.app')

@section('title', 'Blood Donations - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-6xl mx-auto px-4">
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="page-title">Blood Donor Network</h1>
                <p class="mt-1 text-sm text-ink-500">Request or respond to blood donation needs on campus.</p>
            </div>
            <a href="{{ route('blood.create') }}" class="btn-danger">
                + Need Blood
            </a>
        </div>

        <!-- Active Requests -->
        <h2 class="mb-6 font-display text-2xl font-extrabold tracking-tight text-ink-900">Active Requests</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-12">
            @forelse ($requests as $req)
                <div class="card border-l-4 border-l-brutalPink p-6">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <h3 class="text-xl font-bold text-brutalPink">{{ $req->blood_group }}</h3>
                            <p class="text-sm text-ink-500">Needed by {{ $req->requester->name }}</p>
                        </div>
                        <span class="pill {{ $req->urgency === 'Critical' ? 'bg-red-50 text-red-600 border border-red-100' : ($req->urgency === 'High' ? 'bg-brutalPink-50 text-brutalPink-600 border border-brutalPink-100' : 'bg-brass-50 text-brass-700 border border-brass-200') }}">
                            {{ ucfirst($req->urgency) }} Need
                        </span>
                    </div>

                    <p class="text-ink-600 mb-4">{{ $req->reason }}</p>

                    <div class="mb-4 text-sm text-ink-500">
                        <p>Posted {{ $req->created_at->diffForHumans() }}</p>
                    </div>

                    @if (auth()->check() && auth()->id() !== $req->requester_id)
                        <a href="{{ route('blood.show', $req) }}" class="btn-danger btn-block">
                            Can Help?
                        </a>
                    @else
                        <a href="{{ route('blood.show', $req) }}" class="btn-outline btn-block">
                            View Responses
                        </a>
                    @endif
                </div>
            @empty
                <div class="card col-span-2 py-12 text-center">
                    <p class="text-lg text-ink-500">No active blood requests at the moment</p>
                </div>
            @endforelse
        </div>

        <!-- My Requests (if logged in) -->
        @if (auth()->check())
            <h2 class="mb-6 font-display text-2xl font-extrabold tracking-tight text-ink-900">My Requests</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @forelse ($myRequests as $req)
                    <div class="card p-6">
                        <div class="flex justify-between items-start mb-4">
                            <h3 class="text-xl font-bold text-brutalPink">{{ $req->blood_group }}</h3>
                            @if ($req->status === 'open')
                                <form action="{{ route('blood.close', $req) }}" method="POST" style="display: inline;">
                                    @csrf
                                    <button type="submit" class="text-sm text-red-700 hover:text-red-900">Close</button>
                                </form>
                            @else
                                <span class="pill-brand">{{ ucfirst($req->status) }}</span>
                            @endif
                        </div>
                        <p class="text-ink-600 mb-4">{{ $req->reason }}</p>
                        <a href="{{ route('blood.show', $req) }}" class="text-sm text-ink-500 hover:text-ink-800">{{ $req->responses_count }} responses</a>
                    </div>
                @empty
                    <p class="text-ink-500">No active requests</p>
                @endforelse
            </div>
        @endif
    </div>
</div>
@endsection
