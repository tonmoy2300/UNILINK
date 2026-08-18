@extends('layouts.app')

@section('title', $club->name . ' - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-4xl mx-auto px-4">
        <!-- Header -->
        <div class="card overflow-hidden mb-8">
            @if ($club->cover_image)
                <img src="{{ Storage::url($club->cover_image) }}" alt="{{ $club->name }}" class="h-40 w-full object-cover border-b border-ink-200">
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
                    <div class="space-x-2" x-data="{ open: false }">
                        @if ($membership && $membership->status === 'approved')
                            <form action="{{ route('clubs.leave', $club) }}" method="POST" class="inline">
                                @csrf
                                <button class="btn-danger">Leave Club</button>
                            </form>
                        @elseif ($membership && $membership->status === 'pending')
                            <span class="pill bg-blue-100 text-blue-700 border-2 border-ink inline-block">Request Pending</span>
                        @elseif ($membership && $membership->status === 'rejected')
                            <span class="pill bg-coral-100 text-coral-700 border-2 border-ink inline-block">Request Declined</span>
                        @elseif ($club->is_public)
                            <form action="{{ route('clubs.join', $club) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="btn-primary">Join Club</button>
                            </form>
                        @else
                            <button type="button" @click="open = !open" class="btn-primary">Request to Join</button>
                        @endif

                        @can('delete', $club)
                            <form action="{{ route('clubs.destroy', $club) }}" method="POST" class="inline" onsubmit="return confirm('Delete this club permanently?')">
                                @csrf @method('DELETE')
                                <button class="btn-outline">Delete Club</button>
                            </form>
                        @endcan

                        @if (! $membership && ! $club->is_public)
                            <div x-show="open" x-cloak x-transition class="mt-4 w-full">
                                <form action="{{ route('clubs.join', $club) }}" method="POST" class="space-y-3">
                                    @csrf
                                    <textarea
                                        name="request_message"
                                        rows="3"
                                        maxlength="500"
                                        class="field"
                                        placeholder="Tell the club admins why you'd like to join (optional)"
                                    ></textarea>
                                    <button type="submit" class="btn-primary">Send Request</button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if ($isAdmin && $pendingRequests->isNotEmpty())
            <div class="card p-6 mb-8">
                <h3 class="text-lg font-bold mb-4">Pending Join Requests</h3>
                <div class="space-y-3">
                    @foreach ($pendingRequests as $request)
                        <div class="flex justify-between items-center border-b border-ink-200 pb-3">
                            <div>
                                <p class="font-semibold">{{ $request->user->name }}</p>
                                @if ($request->request_message)
                                    <p class="text-sm text-ink-600">{{ $request->request_message }}</p>
                                @endif
                            </div>
                            <div class="space-x-2">
                                <form action="{{ route('clubs.members.approve', [$club, $request]) }}" method="POST" class="inline">
                                    @csrf
                                    <button class="text-sm bg-green-600 text-white rounded-full font-semibold px-3 py-1 shadow-soft-sm hover:bg-green-500 transition-colors duration-150">Approve</button>
                                </form>
                                <form action="{{ route('clubs.members.reject', [$club, $request]) }}" method="POST" class="inline">
                                    @csrf
                                    <button class="text-sm bg-red-500 text-white rounded-full font-semibold px-3 py-1 shadow-soft-sm hover:bg-red-600 transition-colors duration-150">Reject</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Members Section -->
        <div class="card p-6 mb-8">
            <h3 class="text-lg font-bold mb-4">Members ({{ $members->count() }})</h3>
            <div class="space-y-3">
                @foreach ($members as $member)
                    @php
                        $role = $memberRoles->get($member->id, 'member');
                        $roleLabel = match ($role) {
                            'owner' => 'Owner',
                            'admin' => 'Admin',
                            'moderator' => 'Manager',
                            default => 'Member',
                        };
                    @endphp
                    <div class="flex items-center justify-between border-b border-ink-200 pb-3 last:border-b-0">
                        <div class="flex items-center gap-3">
                            <img src="{{ $member->profile_photo_url }}" alt="{{ $member->name }}" class="w-9 h-9 rounded-full border border-ink-200">
                            <div>
                                <p class="font-semibold text-ink-900">{{ $member->name }}</p>
                                <span class="pill {{ $role === 'owner' ? 'bg-blue-100 text-blue-700 border-2 border-ink' : ($role === 'admin' ? 'bg-green-100 text-green-700 border-2 border-ink' : ($role === 'moderator' ? 'bg-pink-100 text-coral-700 border-2 border-ink' : '')) }}">
                                    {{ $roleLabel }}
                                </span>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            @if ($isAdmin && $member->id !== auth()->id())
                                <a href="{{ route('messages.show', $member) }}" class="text-sm font-semibold text-blue-600 hover:text-blue-800">Message</a>
                            @endif
                            @if ($isOwner && $role !== 'owner')
                                <form action="{{ route('clubs.members.role', [$club, $member]) }}" method="POST" class="flex items-center gap-2">
                                    @csrf
                                    <select name="role" onchange="this.form.submit()" class="field !w-auto text-sm py-1.5">
                                        <option value="member" @selected($role === 'member')>Member</option>
                                        <option value="admin" @selected($role === 'admin')>Admin</option>
                                        <option value="moderator" @selected($role === 'moderator')>Manager</option>
                                    </select>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Events Section -->
        <div class="card p-6 mb-8">
            <h3 class="text-lg font-bold mb-4">Upcoming Events</h3>

            @if ($isAdmin)
                <form action="{{ route('clubs.events.store', $club) }}" method="POST" class="space-y-3 mb-6 border-b border-ink-200 pb-6">
                    @csrf
                    <input type="text" name="title" placeholder="Event title" required class="field">
                    <textarea name="description" rows="2" placeholder="Description" required class="field"></textarea>
                    <div class="flex gap-3">
                        <input type="date" name="event_date" class="field">
                        <input type="text" name="location" placeholder="Location" class="field flex-1">
                    </div>
                    <button type="submit" class="btn-primary">Add Event</button>
                </form>
            @endif

            <div class="space-y-3">
                @forelse ($events as $event)
                    <div class="flex justify-between items-start border-b border-ink-200 pb-3 last:border-b-0">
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
                                <button class="text-xs font-semibold text-red-600 hover:text-red-800">Remove</button>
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
                    <h3 class="text-lg font-bold mb-4">Post to Club</h3>
                    <form action="{{ route('clubs.storePost', $club) }}" method="POST" class="space-y-4">
                        @csrf
                        <textarea
                            name="content"
                            class="field"
                            rows="3"
                            placeholder="Share something with the club..."
                            required
                        ></textarea>
                        <div class="flex justify-between items-center">
                            @if ($isAdmin)
                                <label class="flex items-center gap-2 text-sm text-ink-700">
                                    <input type="checkbox" name="is_announcement" value="1" class="rounded border-ink-300 text-blue-500 focus:ring-blue-500">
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
                    <div class="card p-6 {{ $post->type === 'announcement' ? 'border-l-4 border-l-blue-400' : '' }}">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center space-x-3">
                                <img src="{{ $post->user->profile_photo_url }}" alt="{{ $post->user->name }}" class="w-10 h-10 rounded-full border border-ink-200">
                                <div>
                                    <h4 class="font-semibold">{{ $post->user->name }}</h4>
                                    <p class="text-sm text-ink-600">
                                        {{ $post->created_at->diffForHumans() }}
                                        @if ($post->type === 'announcement')
                                            &middot; <span class="text-blue-700 font-semibold">Announcement</span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                            @can('delete', $post)
                                <form action="{{ route('feed.destroy', $post) }}" method="POST">
                                    @csrf @method('DELETE')
                                    <button class="text-xs font-semibold text-red-600 hover:text-red-800">Delete</button>
                                </form>
                            @endcan
                        </div>
                        <p class="text-ink-700">{{ $post->content }}</p>
                        <div class="flex space-x-4 mt-4 text-sm text-ink-600 border-t border-ink-200 pt-3">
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
