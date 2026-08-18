@extends('layouts.app')

@section('title', 'LinkUp - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-6xl mx-auto px-4">
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="page-title">LinkUp</h1>
                <p class="mt-1 text-sm text-ink-500">Find study groups, teammates and hangouts.</p>
            </div>
            <a href="{{ route('linkup.create') }}" class="btn-primary">
                + Post Request
            </a>
        </div>

        <!-- Category Filter -->
        <div class="flex space-x-2 mb-8">
            <a href="{{ route('linkup.index') }}" class="{{ !request('category') ? 'btn-primary' : 'btn-outline' }}">
                All
            </a>
            <a href="{{ route('linkup.index', ['category' => 'study_group']) }}" class="{{ request('category') === 'study_group' ? 'btn-primary' : 'btn-outline' }}">
                Study Groups
            </a>
            <a href="{{ route('linkup.index', ['category' => 'hangout']) }}" class="{{ request('category') === 'hangout' ? 'btn-primary' : 'btn-outline' }}">
                Hangouts
            </a>
            <a href="{{ route('linkup.index', ['category' => 'team_finding']) }}" class="{{ request('category') === 'team_finding' ? 'btn-primary' : 'btn-outline' }}">
                Team Finding
            </a>
        </div>

        <!-- Requests Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @forelse ($requests as $request)
                <div class="card p-6 transition hover:shadow-soft-lg">
                    <div class="flex justify-between items-start mb-3">
                        <div class="flex items-center space-x-3">
                            <img src="{{ $request->user->profile_photo_url }}" alt="{{ $request->user->name }}" class="w-10 h-10 rounded-full border border-ink-200">
                            <div>
                                <h4 class="font-semibold text-ink-900">{{ $request->user->name }}</h4>
                                <span class="pill bg-brutalBlue-50 text-brutalBlue-500 border border-brutalBlue-100">{{ ucfirst(str_replace('_', ' ', $request->category)) }}</span>
                            </div>
                        </div>
                    </div>
                    <h3 class="font-semibold text-ink-900 mb-1">{{ $request->title }}</h3>
                    <p class="text-ink-600 mb-3">{{ Str::limit($request->description, 150) }}</p>
                    <div class="text-sm text-ink-500 mb-4">
                        {{ $request->location ?? 'Location not specified' }}<br>
                        {{ $request->created_at->diffForHumans() }}
                    </div>
                    <a href="{{ route('linkup.show', $request) }}" class="btn-outline btn-block">
                        View Request
                    </a>
                </div>
            @empty
                <div class="col-span-2 text-center py-12">
                    <p class="text-ink-600 text-lg">No requests found</p>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        <div class="mt-8">
            {{ $requests->links() }}
        </div>
    </div>
</div>
@endsection
