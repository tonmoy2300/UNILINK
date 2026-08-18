@extends('layouts.app')

@section('title', 'Admin Dashboard - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto px-4">
        <h1 class="page-title mb-8">Admin Dashboard</h1>

        <!-- Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="card p-6">
                <h3 class="text-ink-600 text-sm font-semibold mb-2">Total Users</h3>
                <p class="text-3xl font-bold text-ink-700">{{ $stats['total_users'] ?? 0 }}</p>
            </div>
            <div class="card p-6">
                <h3 class="text-ink-600 text-sm font-semibold mb-2">Total Clubs</h3>
                <p class="text-3xl font-bold text-green-600">{{ $stats['total_clubs'] ?? 0 }}</p>
            </div>
            <div class="card p-6">
                <h3 class="text-ink-600 text-sm font-semibold mb-2">Total Posts</h3>
                <p class="text-3xl font-bold text-blue-600">{{ $stats['total_posts'] ?? 0 }}</p>
            </div>
            <div class="card p-6">
                <h3 class="text-ink-600 text-sm font-semibold mb-2">Flagged Content</h3>
                <p class="text-3xl font-bold text-red-600">{{ $stats['flagged_content'] ?? 0 }}</p>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="flex space-x-4 mb-8 border-b border-ink-200">
            <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 border-b-2 {{ request('tab') !== 'flagged' ? 'border-blue-500 text-ink-900' : 'border-transparent text-ink-500' }} font-semibold transition-colors duration-150">
                Users
            </a>
            <a href="{{ route('admin.dashboard', ['tab' => 'flagged']) }}" class="px-4 py-2 border-b-2 {{ request('tab') === 'flagged' ? 'border-blue-500 text-ink-900' : 'border-transparent text-ink-500' }} font-semibold transition-colors duration-150">
                Flagged Content
            </a>
        </div>

        <!-- Users Tab -->
        @if (request('tab') !== 'flagged')
            <div class="card overflow-hidden">
                <table class="w-full">
                    <thead class="bg-ink-900">
                        <tr>
                            <th class="px-6 py-3 text-left text-sm font-semibold text-white">User</th>
                            <th class="px-6 py-3 text-left text-sm font-semibold text-white">Email</th>
                            <th class="px-6 py-3 text-left text-sm font-semibold text-white">Joined</th>
                            <th class="px-6 py-3 text-left text-sm font-semibold text-white">Status</th>
                            <th class="px-6 py-3 text-left text-sm font-semibold text-white">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr class="border-t border-ink-200 hover:bg-blue-50">
                                <td class="px-6 py-4">{{ $user->name }}{{ $user->is_admin ? ' (Admin)' : '' }}</td>
                                <td class="px-6 py-4 text-sm text-ink-600">{{ $user->email }}</td>
                                <td class="px-6 py-4 text-sm text-ink-600">{{ $user->created_at->format('M d, Y') }}</td>
                                <td class="px-6 py-4">
                                    @if (! $user->is_active)
                                        <span class="pill bg-coral-100 text-coral-700 border-2 border-ink">Banned</span>
                                    @else
                                        <span class="pill bg-green-50 text-green-600 border border-green-100">Active</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @unless ($user->id === auth()->id())
                                        <div class="flex flex-wrap items-center gap-3">
                                            <form action="{{ route('admin.toggleBan', $user) }}" method="POST" style="display: inline;">
                                                @csrf
                                                <button type="submit" class="text-sm font-semibold {{ ! $user->is_active ? 'text-green-600 hover:text-green-800' : 'text-red-600 hover:text-red-800' }}">
                                                    {{ ! $user->is_active ? 'Unban' : 'Ban' }}
                                                </button>
                                            </form>

                                            @if (($clubs ?? collect())->isNotEmpty())
                                                <form action="{{ route('admin.users.clubAdmin', $user) }}" method="POST" class="flex items-center gap-1">
                                                    @csrf
                                                    <select name="club_id" class="field text-xs py-1" required>
                                                        <option value="">Club&hellip;</option>
                                                        @foreach ($clubs as $clubId => $clubName)
                                                            <option value="{{ $clubId }}">{{ $clubName }}</option>
                                                        @endforeach
                                                    </select>
                                                    <select name="role" class="field text-xs py-1" required>
                                                        <option value="admin">Admin</option>
                                                        <option value="manager">Manager</option>
                                                    </select>
                                                    <button type="submit" class="text-sm font-semibold text-blue-600 hover:text-blue-800">Set</button>
                                                </form>
                                            @endif
                                        </div>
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
                    <div class="card p-6">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <h3 class="font-bold text-ink-900">Reported {{ ucfirst($report->reportable_type) }}</h3>
                                <p class="text-sm text-ink-600">Reported by {{ $report->reporter->name }} &middot; {{ $report->created_at->diffForHumans() }}</p>
                            </div>
                            <span class="pill bg-pink-100 text-coral-700 border-2 border-ink">{{ $report->reason }}</span>
                        </div>
                        <p class="text-ink-700 mb-4">
                            @if ($report->reportable_type === 'post' && $report->reportable)
                                {{ Str::limit($report->reportable->content, 200) }}
                            @elseif ($report->reportable_type === 'club' && $report->reportable)
                                {{ $report->reportable->name }}
                            @elseif ($report->reportable_type === 'user' && $report->reportable)
                                {{ $report->reportable->name }} ({{ $report->reportable->email }})
                            @elseif ($report->reportable_type === 'linkup' && $report->reportable)
                                {{ $report->reportable->title }} &mdash; {{ Str::limit($report->reportable->description, 150) }}
                            @else
                                Content no longer exists
                            @endif
                        </p>
                        <div class="flex gap-3">
                            <form action="{{ route('admin.reports.resolve', $report) }}" method="POST" onsubmit="return confirm('Delete the reported content?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-danger">
                                    Delete &amp; Resolve
                                </button>
                            </form>
                            <form action="{{ route('admin.reports.dismiss', $report) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn-outline">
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
