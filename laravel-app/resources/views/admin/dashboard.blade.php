@extends('layouts.app')

@section('title', 'Admin Dashboard - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto px-4">
        <h1 class="page-title mb-8">Admin Dashboard</h1>

        <!-- Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white border-2 border-ink-900 shadow-brutal p-6">
                <h3 class="text-ink-600 text-sm font-bold uppercase mb-2">Total Users</h3>
                <p class="text-3xl font-bold text-ink-700">{{ $stats['total_users'] ?? 0 }}</p>
            </div>
            <div class="bg-white border-2 border-ink-900 shadow-brutal p-6">
                <h3 class="text-ink-600 text-sm font-bold uppercase mb-2">Total Clubs</h3>
                <p class="text-3xl font-bold text-green-600">{{ $stats['total_clubs'] ?? 0 }}</p>
            </div>
            <div class="bg-white border-2 border-ink-900 shadow-brutal p-6">
                <h3 class="text-ink-600 text-sm font-bold uppercase mb-2">Total Posts</h3>
                <p class="text-3xl font-bold text-blue-600">{{ $stats['total_posts'] ?? 0 }}</p>
            </div>
            <div class="bg-white border-2 border-ink-900 shadow-brutal p-6">
                <h3 class="text-ink-600 text-sm font-bold uppercase mb-2">Flagged Content</h3>
                <p class="text-3xl font-bold text-red-600">{{ $stats['flagged_content'] ?? 0 }}</p>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="flex space-x-4 mb-8 border-b-2 border-ink-900">
            <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 border-b-4 {{ request('tab') !== 'flagged' ? 'border-brass-400 text-ink-900' : 'border-transparent text-ink-600' }} font-bold uppercase">
                Users
            </a>
            <a href="{{ route('admin.dashboard', ['tab' => 'flagged']) }}" class="px-4 py-2 border-b-4 {{ request('tab') === 'flagged' ? 'border-brass-400 text-ink-900' : 'border-transparent text-ink-600' }} font-bold uppercase">
                Flagged Content
            </a>
        </div>

        <!-- Users Tab -->
        @if (request('tab') !== 'flagged')
            <div class="bg-white border-2 border-ink-900 shadow-brutal overflow-hidden">
                <table class="w-full">
                    <thead class="bg-ink-900">
                        <tr>
                            <th class="px-6 py-3 text-left text-sm font-bold uppercase text-white">User</th>
                            <th class="px-6 py-3 text-left text-sm font-bold uppercase text-white">Email</th>
                            <th class="px-6 py-3 text-left text-sm font-bold uppercase text-white">Joined</th>
                            <th class="px-6 py-3 text-left text-sm font-bold uppercase text-white">Status</th>
                            <th class="px-6 py-3 text-left text-sm font-bold uppercase text-white">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr class="border-t-2 border-ink-900 hover:bg-brass-50">
                                <td class="px-6 py-4">{{ $user->name }}{{ $user->is_admin ? ' (Admin)' : '' }}</td>
                                <td class="px-6 py-4 text-sm text-ink-600">{{ $user->email }}</td>
                                <td class="px-6 py-4 text-sm text-ink-600">{{ $user->created_at->format('M d, Y') }}</td>
                                <td class="px-6 py-4">
                                    @if (! $user->is_active)
                                        <span class="px-3 py-1 bg-red-500 text-white border-2 border-ink-900 font-bold uppercase text-xs">Banned</span>
                                    @else
                                        <span class="px-3 py-1 bg-brass-400 text-ink-900 border-2 border-ink-900 font-bold uppercase text-xs">Active</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @unless ($user->id === auth()->id())
                                        <form action="{{ route('admin.toggleBan', $user) }}" method="POST" style="display: inline;">
                                            @csrf
                                            <button type="submit" class="text-sm font-bold uppercase {{ ! $user->is_active ? 'text-green-600 hover:text-green-800' : 'text-red-600 hover:text-red-800' }}">
                                                {{ ! $user->is_active ? 'Unban' : 'Ban' }}
                                            </button>
                                        </form>
                                    @endunless
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-ink-600">No users found</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-6">{{ $users->links() }}</div>
        @endif

        <!-- Flagged Content Tab -->
        @if (request('tab') === 'flagged')
            <div class="space-y-4">
                @forelse ($reports as $report)
                    <div class="bg-white border-2 border-ink-900 shadow-brutal p-6">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <h3 class="font-bold text-ink-900">Reported {{ ucfirst($report->reportable_type) }}</h3>
                                <p class="text-sm text-ink-600">Reported by {{ $report->reporter->name }} &middot; {{ $report->created_at->diffForHumans() }}</p>
                            </div>
                            <span class="px-3 py-1 bg-brutalPink text-white border-2 border-ink-900 font-bold uppercase text-xs">{{ $report->reason }}</span>
                        </div>
                        <p class="text-ink-700 mb-4">
                            @if ($report->reportable_type === 'post' && $report->reportable)
                                {{ Str::limit($report->reportable->content, 200) }}
                            @elseif ($report->reportable_type === 'club' && $report->reportable)
                                {{ $report->reportable->name }}
                            @elseif ($report->reportable_type === 'user' && $report->reportable)
                                {{ $report->reportable->name }} ({{ $report->reportable->email }})
                            @else
                                Content no longer exists
                            @endif
                        </p>
                        <div class="flex gap-3">
                            <form action="{{ route('admin.reports.resolve', $report) }}" method="POST" onsubmit="return confirm('Delete the reported content?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="bg-red-500 text-white border-2 border-ink-900 shadow-brutal-sm px-4 py-2 font-bold uppercase hover:bg-red-600 transition">
                                    Delete &amp; Resolve
                                </button>
                            </form>
                            <form action="{{ route('admin.reports.dismiss', $report) }}" method="POST">
                                @csrf
                                <button type="submit" class="bg-white text-ink-900 border-2 border-ink-900 shadow-brutal-sm px-4 py-2 font-bold uppercase hover:bg-ink-50 transition">
                                    Dismiss
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="text-ink-600 text-center py-8">No flagged content</p>
                @endforelse
            </div>
            <div class="mt-6">{{ $reports->links() }}</div>
        @endif
    </div>
</div>
@endsection
