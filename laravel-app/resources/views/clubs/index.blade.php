@extends('layouts.app')

@section('title', 'Clubs - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-6xl mx-auto px-4">
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="page-title">Clubs & Communities</h1>
                <p class="mt-1 text-sm text-ink-500">Find your people and get involved on campus.</p>
            </div>
            <a href="{{ route('clubs.create') }}" class="btn-primary">
                + Create Club
            </a>
        </div>

        <!-- Search -->
        <form action="{{ route('clubs.index') }}" method="GET" class="mb-8">
            <div class="flex gap-2">
                <input
                    type="text"
                    name="search"
                    placeholder="Search clubs..."
                    value="{{ request('search') }}"
                    class="field flex-1"
                >
                <button type="submit" class="btn-outline">
                    Search
                </button>
            </div>
        </form>

        <!-- Clubs Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse ($clubs as $club)
                <div class="card flex flex-col overflow-hidden transition hover:shadow-brutal-lg">
                    <div class="flex items-center gap-4 border-b-2 border-ink-900 p-5">
                        @if ($club->cover_image)
                            <img src="{{ Storage::url($club->cover_image) }}" alt="{{ $club->name }}" class="h-12 w-12 rounded-none border-2 border-ink-900 object-cover">
                        @else
                            <div class="avatar-mono h-12 w-12 shrink-0 text-lg">{{ Str::of($club->name)->substr(0, 2)->upper() }}</div>
                        @endif
                        <div class="min-w-0">
                            <h3 class="truncate text-lg font-semibold text-ink-900">{{ $club->name }}</h3>
                            <span class="pill-brand">{{ $club->category ?? 'Community' }}</span>
                        </div>
                    </div>
                    <div class="flex flex-1 flex-col p-5">
                        <p class="mb-4 flex-1 text-sm text-ink-600">{{ Str::limit($club->description, 100) }}</p>

                        <div class="mb-4 flex items-center gap-4 text-sm text-ink-500">
                            <span>{{ $club->members_count ?? 0 }} members</span>
                            <span>{{ $club->posts_count ?? 0 }} posts</span>
                        </div>

                        <a href="{{ route('clubs.show', $club) }}" class="btn-outline btn-block">
                            View Club
                        </a>
                    </div>
                </div>
            @empty
                <div class="col-span-3 py-12 text-center">
                    <p class="text-lg text-ink-500">No clubs found. <a href="{{ route('clubs.create') }}" class="text-ink-800 underline">Create one!</a></p>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        <div class="mt-8">
            {{ $clubs->links() }}
        </div>
    </div>
</div>
@endsection
