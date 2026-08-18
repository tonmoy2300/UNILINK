@extends('layouts.app')

@section('title', 'Competitions - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-6xl mx-auto px-4">
        <div class="flex justify-between items-center mb-8">
            <h1 class="page-title">Competitions</h1>
            <a href="{{ route('competitions.create') }}" class="btn-primary">
                + Host a Competition
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse ($competitions as $competition)
                <div class="card flex flex-col p-6 transition hover:shadow-soft-lg">
                    <div class="flex justify-between items-start mb-2">
                        <h3 class="text-xl font-bold text-ink-900">{{ $competition->name }}</h3>
                        @if ($competition->status !== 'open')
                            <span class="pill bg-red-50 text-red-600 border border-red-100 shrink-0">Closed</span>
                        @else
                            <span class="pill bg-brutalBlue-50 text-brutalBlue-500 border border-brutalBlue-100 shrink-0">Open</span>
                        @endif
                    </div>
                    <p class="text-ink-600 text-sm mb-4">{{ Str::limit($competition->description, 100) }}</p>
                    <div class="text-sm text-ink-600 space-y-1 mb-4">
                        @if ($competition->date)
                            <p>Date: {{ $competition->date->format('M d, Y') }}</p>
                        @endif
                        @if ($competition->prize_pool)
                            <p>Prize: {{ $competition->prize_pool }}</p>
                        @endif
                        <p>{{ $competition->requests_count ?? 0 }}{{ $competition->max_participants ? ' / ' . $competition->max_participants : '' }} registered</p>
                    </div>
                    <a href="{{ route('competitions.show', $competition) }}" class="btn-outline btn-block mt-auto">
                        View Details
                    </a>
                </div>
            @empty
                <div class="col-span-3 text-center py-12">
                    <p class="text-ink-600 text-lg">No competitions posted yet. <a href="{{ route('competitions.create') }}" class="text-ink-900 font-bold hover:underline">Host one!</a></p>
                </div>
            @endforelse
        </div>

        <div class="mt-8">
            {{ $competitions->links() }}
        </div>
    </div>
</div>
@endsection
