@extends('layouts.app')

@section('title', 'Home Feed - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-6xl mx-auto px-4">
        <div class="grid grid-cols-3 gap-8">
            <!-- Main Feed -->
            <div class="col-span-2 space-y-6">
                <!-- Create Post Form -->
                <div class="card p-6">
                    <h3 class="text-lg font-bold uppercase text-ink-900 mb-4">Share Your Update</h3>
                    <form action="{{ route('feed.store') }}" method="POST" class="space-y-4">
                        @csrf
                        <textarea
                            name="content"
                            class="w-full px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-brass-400 focus:border-ink-900"
                            rows="3"
                            placeholder="What's on your mind?"
                        ></textarea>
                        <button
                            type="submit"
                            class="btn btn-primary w-full"
                        >
                            Post
                        </button>
                    </form>
                </div>

                <!-- Posts Feed -->
                @forelse ($posts as $post)
                    <div class="card p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center space-x-3">
                                <img src="{{ $post->user->profile_photo_url }}" alt="{{ $post->user->name }}" class="w-10 h-10 rounded-full border-2 border-ink-900">
                                <div>
                                    <h4 class="font-bold text-ink-900">{{ $post->user->name }}</h4>
                                    <p class="text-sm text-ink-600">{{ $post->created_at->diffForHumans() }}</p>
                                </div>
                            </div>
                        </div>
                        <p class="text-ink-700 mb-4">{{ $post->content }}</p>

                        <!-- Engagement Stats -->
                        <div class="flex space-x-4 text-sm text-ink-600 border-t-2 border-ink-900 pt-3">
                            <span>{{ $post->likes_count ?? 0 }} Likes</span>
                            <span>{{ $post->comments_count ?? 0 }} Comments</span>
                        </div>

                        <!-- Like Button -->
                        <div class="flex space-x-4 mt-4 border-t-2 border-ink-900 pt-3">
                            <form action="{{ route('feed.like', $post) }}" method="POST" style="display: inline;">
                                @csrf
                                <button type="submit" class="flex-1 text-center py-2 {{ $post->liked_by_viewer ? 'text-ink-900 font-bold' : 'text-ink-700' }} hover:bg-brass-400 rounded-none transition">
                                    {{ $post->liked_by_viewer ? 'Liked' : 'Like' }}
                                </button>
                            </form>
                            <a href="{{ route('feed.show', $post) }}" class="flex-1 text-center py-2 text-ink-700 hover:bg-brass-400 rounded-none transition">
                                View
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="card p-6 text-center text-ink-600">
                        No posts yet. Be the first to share!
                    </div>
                @endforelse

                <!-- Pagination -->
                <div class="mt-8">
                    {{ $posts->links() }}
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Quick Actions -->
                <div class="card p-6">
                    <h3 class="text-lg font-bold uppercase text-ink-900 mb-4">Quick Actions</h3>
                    <div class="space-y-2">
                        <a href="{{ route('clubs.index') }}" class="block px-4 py-2 bg-brass-400 text-ink-900 border-2 border-ink-900 font-bold rounded-none hover:bg-brass-300 transition">
                            → Clubs
                        </a>
                        <a href="{{ route('linkup.index') }}" class="block px-4 py-2 bg-brass-400 text-ink-900 border-2 border-ink-900 font-bold rounded-none hover:bg-brass-300 transition">
                            → LinkUp
                        </a>
                        <a href="{{ route('blood.index') }}" class="block px-4 py-2 bg-brass-400 text-ink-900 border-2 border-ink-900 font-bold rounded-none hover:bg-brass-300 transition">
                            → Blood Donations
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
