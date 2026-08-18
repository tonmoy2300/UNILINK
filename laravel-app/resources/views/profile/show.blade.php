@extends('layouts.app')

@section('title', $profileUser->name . ' Profile - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-4xl mx-auto px-4">
        <!-- Profile Header -->
        <div class="card p-8 mb-8">
            <div class="flex justify-between items-start mb-6">
                <div class="flex items-center space-x-6">
                    <img src="{{ $profileUser->profile_photo_url }}" alt="{{ $profileUser->name }}" class="w-24 h-24 rounded-full object-cover border border-ink-200">
                    <div>
                        <h1 class="page-title">{{ $profileUser->name }}</h1>
                        <p class="text-ink-600">{{ '@' . $profileUser->username }} &middot; {{ $profileUser->email }}</p>
                        <p class="text-ink-600 mt-2">{{ $profileUser->bio ?? 'No bio yet' }}</p>
                        <div class="flex space-x-4 mt-4 text-sm text-ink-600">
                            <span>{{ $profileUser->blood_responses_count ?? 0 }} blood donations</span>
                            <span>{{ $profileUser->posts_count ?? 0 }} posts</span>
                            <span>{{ $profileUser->clubs_count ?? 0 }} clubs</span>
                        </div>
                    </div>
                </div>
                <div>
                    <a href="{{ route('profile.edit') }}" class="btn btn-primary">
                        Edit Profile
                    </a>
                </div>
            </div>

            @if ($profileUser->department || $profileUser->batch_year)
                <div class="mt-6 pt-6 border-t border-ink-200 text-sm text-ink-600">
                    {{ $profileUser->department }} @if($profileUser->batch_year) &middot; Batch {{ $profileUser->batch_year }} @endif
                </div>
            @endif

            @if ($profileUser->blood_group)
                <div class="mt-2">
                    <p class="text-lg font-bold text-red-600">Blood Group: {{ $profileUser->blood_group }}</p>
                </div>
            @endif

            @if ($profileUser->interests->isNotEmpty())
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($profileUser->interests as $interest)
                        <span class="pill-brand">{{ $interest->name }}</span>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Activity Tabs -->
        <div class="flex space-x-4 mb-8 border-b border-ink-200">
            <a href="?tab=posts" class="px-4 py-2 border-b-2 {{ request('tab') !== 'clubs' ? 'border-brass-500 text-ink-900' : 'border-transparent text-ink-500' }} font-semibold transition-colors duration-150">
                Posts
            </a>
            <a href="?tab=clubs" class="px-4 py-2 border-b-2 {{ request('tab') === 'clubs' ? 'border-brass-500 text-ink-900' : 'border-transparent text-ink-500' }} font-semibold transition-colors duration-150">
                Clubs
            </a>
        </div>

        <!-- Posts -->
        @if (request('tab') !== 'clubs')
            <div class="space-y-4">
                @forelse ($profileUser->posts()->latest()->get() as $post)
                    <div class="card p-6">
                        <p class="text-ink-700 mb-4">{{ $post->content }}</p>
                        <p class="text-sm text-ink-600">{{ $post->created_at->diffForHumans() }}</p>
                    </div>
                @empty
                    <p class="text-ink-600 text-center py-8">No posts yet</p>
                @endforelse
            </div>
        @endif

        <!-- Clubs -->
        @if (request('tab') === 'clubs')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @forelse ($profileUser->clubs as $club)
                    <div class="card p-6">
                        <h3 class="text-xl font-bold text-ink-900 mb-2">{{ $club->name }}</h3>
                        <p class="text-ink-600 text-sm mb-4">{{ Str::limit($club->description, 100) }}</p>
                        <a href="{{ route('clubs.show', $club) }}" class="text-ink-700 hover:text-ink-900 text-sm font-semibold">
                            View Club &rarr;
                        </a>
                    </div>
                @empty
                    <p class="text-ink-600">Not a member of any clubs yet</p>
                @endforelse
            </div>
        @endif
    </div>
</div>
@endsection
