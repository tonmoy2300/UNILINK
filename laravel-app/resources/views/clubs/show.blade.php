@extends('layouts.app')

@section('title', $club->name . ' - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-4xl mx-auto px-4">
        <!-- Header -->
        <div class="card overflow-hidden mb-8">
            @if ($club->cover_image)
                <img src="{{ Storage::url($club->cover_image) }}" alt="{{ $club->name }}" class="h-40 w-full object-cover border-b-2 border-ink-900">
            @endif
            <div class="p-8">
                <div class="flex justify-between items-start">
                    <div>
                        <h1 class="page-title mb-2">{{ $club->name }}</h1>
                        <p class="text-ink-700 mb-4">{{ $club->description }}</p>
                        <div class="flex space-x-4 text-sm text-ink-600">
                            <span>{{ $club->members_count ?? 0 }} members</span>
                            <span>{{ $club->posts_count ?? 0 }} posts</span>
                            <span>Created {{ $club->created_at->format('M d, Y') }}</span>
                        </div>
                    </div>
                    <div class="space-x-2">
                        @if ($membership && $membership->status === 'approved')
                            <form action="{{ route('clubs.leave', $club) }}" method="POST" class="inline">
                                @csrf
                                <button class="btn-danger">Leave Club</button>
                            </form>
                        @elseif ($membership && $membership->status === 'pending')
                            <span class="pill bg-brass-400 text-ink-900 inline-block">Request Pending</span>
                        @elseif ($membership && $membership->status === 'rejected')
                            <span class="pill bg-red-500 text-white inline-block">Request Declined</span>
                        @else
                            <form action="{{ route('clubs.join', $club) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="btn-primary">
                                    {{ $club->is_public ? 'Join Club' : 'Request to Join' }}
                                </button>
                            </form>
                        @endif

                        @can('delete', $club)
                            <form action="{{ route('clubs.destroy', $club) }}" method="POST" class="inline" onsubmit="return confirm('Delete this club permanently?')">
                                @csrf @method('DELETE')
                                <button class="btn-outline">Delete Club</button>
                            </form>
                        @endcan
                    </div>
                </div>
            </div>
        </div>

        @if ($isAdmin && $pendingRequests->isNotEmpty())
            <div class="card p-6 mb-8">
                <h3 class="text-lg font-bold uppercase mb-4">Pending Join Requests</h3>
                <div class="space-y-3">
                    @foreach ($pendingRequests as $request)
                        <div class="flex justify-between items-center border-b-2 border-ink-900 pb-3">
                            <div>
                                <p class="font-semibold">{{ $request->user->name }}</p>
                                @if ($request->request_message)
                                    <p class="text-sm text-ink-600">{{ $request->request_message }}</p>
                                @endif
                            </div>
                            <div class="space-x-2">
                                <form action="{{ route('clubs.members.approve', [$club, $request]) }}" method="POST" class="inline">
                                    @csrf
                                    <button class="text-sm bg-green-600 text-white border-2 border-ink-900 font-bold uppercase px-3 py-1 hover:bg-green-500">Approve</button>
                                </form>
                                <form action="{{ route('clubs.members.reject', [$club, $request]) }}" method="POST" class="inline">
                                    @csrf
                                    <button class="text-sm bg-red-500 text-white border-2 border-ink-900 font-bold uppercase px-3 py-1 hover:bg-red-600">Reject</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Events Section -->
        <div class="card p-6 mb-8">
            <h3 class="text-lg font-bold uppercase mb-4">Upcoming Events</h3>

            @if ($isAdmin)
                <form action="{{ route('clubs.events.store', $club) }}" method="POST" class="space-y-3 mb-6 border-b-2 border-ink-900 pb-6">
                    @csrf
                    <input type="text" name="title" placeholder="Event title" required class="w-full px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-brass-400 focus:border-ink-900">
                    <textarea name="description" rows="2" placeholder="Description" required class="w-full px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-brass-400 focus:border-ink-900"></textarea>
                    <div class="flex gap-3">
                        <input type="date" name="event_date" class="px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-brass-400 focus:border-ink-900">
                        <input type="text" name="location" placeholder="Location" class="flex-1 px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-brass-400 focus:border-ink-900">
                    </div>
                    <button type="submit" class="btn-primary">Add Event</button>
                </form>
            @endif

            <div class="space-y-3">
                @forelse ($events as $event)
                    <div class="flex justify-between items-start border-b-2 border-ink-900 pb-3 last:border-b-0">
                        <div>
                            <p class="font-semibold text-ink-900">{{ $event->title }}</p>
                            <p class="text-sm text-ink-600">{{ $event->description }}</p>
                            <p class="text-xs text-ink-600 mt-1">
                                @if ($event->event_date) {{ $event->event_date->format('M d, Y') }} @endif
                                @if ($event->location) &middot; {{ $event->location }} @endif
                            </p>
                        </div>
                        @if ($isAdmin)
                            <form action="{{ route('clubs.events.destroy', [$club, $event]) }}" method="POST">
                                @csrf @method('DELETE')
                                <button class="text-xs font-bold uppercase text-red-600 hover:text-red-800">Remove</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-ink-600 text-center py-4">No upcoming events</p>
                @endforelse
            </div>
        </div>

        <!-- Posts Section -->
        <div id="posts">
            @if ($is_member)
                <div class="card p-6 mb-6">
                    <h3 class="text-lg font-bold uppercase mb-4">Post to Club</h3>
                    <form action="{{ route('clubs.storePost', $club) }}" method="POST" class="space-y-4">
                        @csrf
                        <textarea
                            name="content"
                            class="w-full px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-brass-400 focus:border-ink-900"
                            rows="3"
                            placeholder="Share something with the club..."
                            required
                        ></textarea>
                        <div class="flex justify-between items-center">
                            @if ($isAdmin)
                                <label class="flex items-center gap-2 text-sm text-ink-700">
                                    <input type="checkbox" name="is_announcement" value="1" class="rounded-none border-2 border-ink-900">
                                    Post as announcement (notifies all members)
                                </label>
                            @else
                                <span></span>
                            @endif
                            <button type="submit" class="btn-primary">
                                Post
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            <div class="space-y-4">
                @forelse ($posts as $post)
                    <div class="card p-6 {{ $post->type === 'announcement' ? 'border-l-4 border-l-brass-400' : '' }}">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center space-x-3">
                                <img src="{{ $post->user->profile_photo_url }}" alt="{{ $post->user->name }}" class="w-10 h-10 rounded-full border-2 border-ink-900">
                                <div>
                                    <h4 class="font-semibold">{{ $post->user->name }}</h4>
                                    <p class="text-sm text-ink-600">
                                        {{ $post->created_at->diffForHumans() }}
                                        @if ($post->type === 'announcement')
                                            &middot; <span class="text-ink-900 font-bold uppercase">Announcement</span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                            @can('delete', $post)
                                <form action="{{ route('feed.destroy', $post) }}" method="POST">
                                    @csrf @method('DELETE')
                                    <button class="text-xs font-bold uppercase text-red-600 hover:text-red-800">Delete</button>
                                </form>
                            @endcan
                        </div>
                        <p class="text-ink-700">{{ $post->content }}</p>
                        <div class="flex space-x-4 mt-4 text-sm text-ink-600 border-t-2 border-ink-900 pt-3">
                            <span>{{ $post->likes_count ?? 0 }} Likes</span>
                            <span>{{ $post->comments_count ?? 0 }} Comments</span>
                        </div>
                    </div>
                @empty
                    <p class="text-ink-600 text-center py-8">No posts yet</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
