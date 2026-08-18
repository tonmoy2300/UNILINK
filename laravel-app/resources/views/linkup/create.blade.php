@extends('layouts.app')

@section('title', 'Post LinkUp Request - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-2xl mx-auto px-4">
        <h1 class="page-title mb-8">Find Your People</h1>

        <div class="card p-8">
            <form action="{{ route('linkup.store') }}" method="POST" class="space-y-6">
                @csrf

                <div>
                    <label for="title" class="block text-sm font-bold uppercase text-ink-700 mb-2">Title</label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        value="{{ old('title') }}"
                        placeholder="e.g., Study group for finals"
                        class="w-full px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-brass-400 focus:border-brass-400"
                        required
                    >
                    @error('title')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="category" class="block text-sm font-bold uppercase text-ink-700 mb-2">What are you looking for?</label>
                    <select
                        id="category"
                        name="category"
                        class="w-full px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-brass-400 focus:border-brass-400"
                        required
                    >
                        <option value="">Select category</option>
                        <option value="study_group">Study Group</option>
                        <option value="hangout">Hangout / Friends</option>
                        <option value="team_finding">Team Finding (Project/Sports)</option>
                    </select>
                </div>

                <div>
                    <label for="description" class="block text-sm font-bold uppercase text-ink-700 mb-2">Description</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="5"
                        placeholder="Tell others what you're looking for..."
                        class="w-full px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-brass-400 focus:border-brass-400"
                        required
                    >{{ old('description') }}</textarea>
                </div>

                <div>
                    <label for="location" class="block text-sm font-bold uppercase text-ink-700 mb-2">Location (Optional)</label>
                    <input
                        type="text"
                        id="location"
                        name="location"
                        placeholder="e.g., Library, Campus Cafe"
                        value="{{ old('location') }}"
                        class="w-full px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-brass-400 focus:border-brass-400"
                    >
                </div>

                <div>
                    <label for="starts_at" class="block text-sm font-bold uppercase text-ink-700 mb-2">Date &amp; Time (Optional)</label>
                    <input
                        type="datetime-local"
                        id="starts_at"
                        name="starts_at"
                        value="{{ old('starts_at') }}"
                        class="w-full px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-brass-400 focus:border-brass-400"
                    >
                    @error('starts_at')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex gap-4">
                    <button
                        type="submit"
                        class="btn-primary flex-1"
                    >
                        Post Request
                    </button>
                    <a href="{{ route('linkup.index') }}" class="btn-outline flex-1 text-center">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
