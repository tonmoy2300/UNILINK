@extends('layouts.app')

@section('title', 'Create Club - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-2xl mx-auto px-4">
        <h1 class="page-title mb-8">Create New Club</h1>

        <div class="card p-8">
            <form action="{{ route('clubs.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <div>
                    <label for="name" class="block text-sm font-display font-semibold text-title mb-2">Club Name</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        class="field @error('name') border-red-500 @enderror"
                        required
                    >
                    @error('name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="block text-sm font-display font-semibold text-title mb-2">Description</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="5"
                        class="field @error('description') border-red-500 @enderror"
                        required
                    >{{ old('description') }}</textarea>
                    @error('description')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="category" class="block text-sm font-display font-semibold text-title mb-2">Category</label>
                    <input
                        type="text"
                        id="category"
                        name="category"
                        value="{{ old('category') }}"
                        placeholder="e.g., Technology, Arts, Sports"
                        class="field"
                    >
                </div>

                <div>
                    <label for="cover_image" class="block text-sm font-display font-semibold text-title mb-2">Cover Image (optional)</label>
                    <input type="file" id="cover_image" name="cover_image" accept="image/png,image/jpeg,image/webp" class="w-full text-sm">
                    @error('cover_image')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" id="is_public" name="is_public" value="1" checked class="rounded border-ink-300 text-blue-500 focus:ring-blue-500">
                    <label for="is_public" class="text-sm text-ink-700">Anyone can join without approval</label>
                </div>

                <div class="flex gap-4">
                    <button
                        type="submit"
                        class="btn-primary flex-1"
                    >
                        Create Club
                    </button>
                    <a href="{{ route('clubs.index') }}" class="btn-outline flex-1 text-center">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
