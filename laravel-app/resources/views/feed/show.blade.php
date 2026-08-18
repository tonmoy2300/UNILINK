@extends('layouts.app')

@section('title', 'Post - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-2xl mx-auto px-4 space-y-6">
        <div class="card p-6">
            <div class="flex items-center space-x-3 mb-4">
                <img src="{{ $post->user->profile_photo_url }}" alt="{{ $post->user->name }}" class="w-10 h-10 rounded-full border-2 border-ink-900">
                <div>
                    <h4 class="font-bold text-ink-900">{{ $post->user->name }}</h4>
                    <p class="text-sm text-ink-600">{{ $post->created_at->diffForHumans() }}</p>
                </div>
            </div>
            <p class="text-ink-700 mb-4">{{ $post->content }}</p>
            <div class="flex space-x-4 text-sm text-ink-600 border-t-2 border-ink-900 pt-3">
                <span>{{ $post->likes_count }} Likes</span>
                <span>{{ $post->comments_count }} Comments</span>
            </div>

            <div class="mt-3 flex gap-4">
                @can('delete', $post)
                    <form action="{{ route('feed.destroy', $post) }}" method="POST">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-sm font-bold uppercase text-red-600 hover:text-red-800">Delete Post</button>
                    </form>
                @endcan
                @if ($post->user_id !== auth()->id())
                    <form action="{{ route('reports.store') }}" method="POST" onsubmit="this.reason.value = prompt('Why are you reporting this post?') || ''; return this.reason.value !== '';">
                        @csrf
                        <input type="hidden" name="reportable_type" value="post">
                        <input type="hidden" name="reportable_id" value="{{ $post->id }}">
                        <input type="hidden" name="reason">
                        <button type="submit" class="text-sm text-ink-600 hover:text-ink-700">Report</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card p-6">
            <h3 class="text-lg font-bold uppercase text-ink-900 mb-4">Comments</h3>
            <form action="{{ route('feed.comment', $post) }}" method="POST" class="mb-6 space-y-3">
                @csrf
                <textarea name="comment_text" rows="2" class="w-full px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-brass-400 focus:border-ink-900" placeholder="Write a comment..." required></textarea>
                <button type="submit" class="btn btn-primary">Comment</button>
            </form>

            <div class="space-y-4">
                @forelse ($post->comments as $comment)
                    <div class="flex justify-between items-start border-t-2 border-ink-900 pt-4">
                        <div>
                            <p class="font-bold text-sm text-ink-900">{{ $comment->user->name }}</p>
                            <p class="text-ink-700">{{ $comment->comment_text }}</p>
                            <p class="text-xs text-ink-600 mt-1">{{ $comment->created_at->diffForHumans() }}</p>
                        </div>
                        @can('delete', $comment)
                            <form action="{{ route('feed.comment.destroy', $comment) }}" method="POST">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs font-bold uppercase text-red-600 hover:text-red-800">Delete</button>
                            </form>
                        @endcan
                    </div>
                @empty
                    <p class="text-ink-600 text-center py-4">No comments yet</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
