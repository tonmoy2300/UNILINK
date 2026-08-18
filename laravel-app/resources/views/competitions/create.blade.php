@extends('layouts.app')

@section('title', 'Host a Competition - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-2xl mx-auto px-4">
        <h1 class="page-title mb-8">Host a Competition</h1>

        <div class="card p-8">
            <form action="{{ route('competitions.store') }}" method="POST" class="space-y-6">
                @csrf

                <div>
                    <label for="name" class="block text-sm font-bold uppercase text-ink-700 mb-2">Competition Name</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" class="w-full px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-brass-400 focus:border-ink-900" required>
                    @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="description" class="block text-sm font-bold uppercase text-ink-700 mb-2">Description</label>
                    <textarea id="description" name="description" rows="4" class="w-full px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-brass-400 focus:border-ink-900">{{ old('description') }}</textarea>
                    @error('description')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="date" class="block text-sm font-bold uppercase text-ink-700 mb-2">Date</label>
                        <input type="date" id="date" name="date" value="{{ old('date') }}" class="w-full px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-brass-400 focus:border-ink-900">
                        @error('date')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="max_participants" class="block text-sm font-bold uppercase text-ink-700 mb-2">Max Participants</label>
                        <input type="number" id="max_participants" name="max_participants" value="{{ old('max_participants') }}" class="w-full px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-brass-400 focus:border-ink-900">
                        @error('max_participants')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="prize_pool" class="block text-sm font-bold uppercase text-ink-700 mb-2">Prize (Optional)</label>
                    <input type="text" id="prize_pool" name="prize_pool" value="{{ old('prize_pool') }}" placeholder="e.g., $500 + Trophies" class="w-full px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-brass-400 focus:border-ink-900">
                    @error('prize_pool')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="flex gap-4">
                    <button type="submit" class="btn-primary flex-1">
                        Create Competition
                    </button>
                    <a href="{{ route('competitions.index') }}" class="btn-outline flex-1 text-center">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
