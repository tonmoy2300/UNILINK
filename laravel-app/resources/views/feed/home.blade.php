@extends('layouts.app')

@section('title', 'Home Feed - UNILINK')

@section('content')
<div class="py-10">
    <div class="max-w-6xl mx-auto px-4">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Main Feed -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Composer -->
                <div class="card p-6">
                    <form action="{{ route('feed.store') }}" method="POST" class="flex gap-4">
                        @csrf
                        <img src="{{ auth()->user()->profile_photo_url }}" alt="{{ auth()->user()->name }}" class="w-11 h-11 rounded-full border-2 border-ink shrink-0">
                        <div class="flex-1 space-y-3">
                            <textarea
                                name="content"
                                class="field"
                                rows="3"
                                placeholder="What's happening on campus, {{ explode(' ', auth()->user()->name)[0] }}?"
                            ></textarea>
                            <div class="flex justify-end">
                                <button type="submit" class="btn-primary">Post</button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Posts Feed -->
                @forelse ($posts as $post)
                    <article class="card-static">
                        <div class="flex items-center space-x-3 mb-4">
                            <img src="{{ $post->user->profile_photo_url }}" alt="{{ $post->user->name }}" class="w-11 h-11 rounded-full border-2 border-ink">
                            <div>
                                <h4 class="font-display font-bold text-ink-900 leading-tight">{{ $post->user->name }}</h4>
                                <p class="text-sm text-ink-500">{{ $post->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                        <p class="text-ink-700 whitespace-pre-line mb-4">{{ $post->content }}</p>

                        <div class="flex items-center gap-2 border-t-2 border-ink-100 pt-3">
                            <form action="{{ route('feed.like', $post) }}" method="POST">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-full border-2 px-3 py-1.5 text-sm font-semibold transition-colors duration-150 {{ $post->liked_by_viewer ? 'bg-yellow-100 border-ink text-title' : 'border-transparent text-ink-600 hover:border-ink hover:bg-cream' }}">
                                    <span aria-hidden="true">{{ $post->liked_by_viewer ? '&#9733;' : '&#9734;' }}</span>
                                    {{ $post->likes_count ?? 0 }} {{ Str::plural('Like', $post->likes_count ?? 0) }}
                                </button>
                            </form>
                            <a href="{{ route('feed.show', $post) }}" class="inline-flex items-center gap-1.5 rounded-full border-2 border-transparent px-3 py-1.5 text-sm font-semibold text-ink-600 hover:border-ink hover:bg-cream transition-colors duration-150">
                                <span aria-hidden="true">&#128172;</span>
                                {{ $post->comments_count ?? 0 }} {{ Str::plural('Comment', $post->comments_count ?? 0) }}
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="card-static text-center py-12">
                        <p class="text-ink-700 font-semibold mb-1">No posts yet</p>
                        <p class="text-ink-500 text-sm">Be the first to share something with campus.</p>
                    </div>
                @endforelse

                <!-- Pagination -->
                <div class="mt-8">
                    {{ $posts->links() }}
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- You -->
                <div class="card p-5">
                    <div class="flex items-center gap-3">
                        <img src="{{ auth()->user()->profile_photo_url }}" alt="{{ auth()->user()->name }}" class="w-14 h-14 rounded-full border-2 border-ink">
                        <div class="min-w-0">
                            <p class="font-display font-bold text-ink-900 truncate">{{ auth()->user()->name }}</p>
                            <p class="text-sm text-ink-500 truncate">{{ '@' . auth()->user()->username }}</p>
                        </div>
                    </div>
                    <a href="{{ route('profile.show') }}" class="btn-outline mt-3 text-sm">View your profile</a>
                </div>

                <!-- Quick Actions -->
                <div class="card p-5">
                    <h3 class="font-display font-bold text-ink-900 mb-4">Quick Actions</h3>
                    <div class="space-y-2">
                        <a href="{{ route('clubs.index') }}" class="flex items-center gap-3 rounded-xl px-2 py-2 hover:bg-cream transition-colors duration-150">
                            <span class="icon-chip bg-blue-200" aria-hidden="true">&#127942;</span>
                            <span class="font-semibold text-title">Browse Clubs</span>
                        </a>
                        <a href="{{ route('linkup.index') }}" class="flex items-center gap-3 rounded-xl px-2 py-2 hover:bg-cream transition-colors duration-150">
                            <span class="icon-chip bg-pink-200" aria-hidden="true">&#128101;</span>
                            <span class="font-semibold text-title">Find a LinkUp</span>
                        </a>
                        <a href="{{ route('blood.index') }}" class="flex items-center gap-3 rounded-xl px-2 py-2 hover:bg-cream transition-colors duration-150">
                            <span class="icon-chip bg-coral-200" aria-hidden="true">&#129657;</span>
                            <span class="font-semibold text-title">Blood Donations</span>
                        </a>
                        <a href="{{ route('competitions.index') }}" class="flex items-center gap-3 rounded-xl px-2 py-2 hover:bg-cream transition-colors duration-150">
                            <span class="icon-chip bg-green-200" aria-hidden="true">&#127942;</span>
                            <span class="font-semibold text-title">Competitions</span>
                        </a>
                        <a href="{{ route('messages.index') }}" class="flex items-center gap-3 rounded-xl px-2 py-2 hover:bg-cream transition-colors duration-150">
                            <span class="icon-chip bg-yellow-200" aria-hidden="true">&#9993;</span>
                            <span class="font-semibold text-title">Messages</span>
                        </a>
                    </div>
                </div>

                <!-- Community Pulse -->
                <div class="card p-5">
                    <h3 class="font-display font-bold text-ink-900 mb-4">Campus Pulse</h3>
                    <dl class="space-y-3 text-sm">
                        <div class="flex items-center justify-between">
                            <dt class="text-ink-600">Open LinkUp requests</dt>
                            <dd class="pill-brand">{{ $pulse['open_linkups'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-ink-600">Active blood requests</dt>
                            <dd class="pill bg-coral-100 text-coral-700">{{ $pulse['open_blood_requests'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-ink-600">Clubs on campus</dt>
                            <dd class="pill bg-blue-100 text-blue-700">{{ $pulse['active_clubs'] }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
