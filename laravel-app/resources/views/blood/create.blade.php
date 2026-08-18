@extends('layouts.app')

@section('title', 'Request Blood - UNILINK')

@section('content')
<div class="py-12">
    <div class="max-w-2xl mx-auto px-4">
        <h1 class="page-title mb-4 text-brutalPink">Blood Donation Request</h1>
        <p class="text-ink-600 mb-8">Your information will be kept private and only shared with donors who offer help.</p>

        <div class="card p-8">
            <form action="{{ route('blood.store') }}" method="POST" class="space-y-6">
                @csrf

                <div>
                    <label for="blood_group" class="block text-sm font-bold uppercase text-ink-700 mb-2">Blood Group Needed</label>
                    <select
                        id="blood_group"
                        name="blood_group"
                        class="w-full px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-red-500 focus:border-red-500"
                        required
                    >
                        <option value="">Select blood group</option>
                        <option value="O+">O+</option>
                        <option value="O-">O-</option>
                        <option value="A+">A+</option>
                        <option value="A-">A-</option>
                        <option value="B+">B+</option>
                        <option value="B-">B-</option>
                        <option value="AB+">AB+</option>
                        <option value="AB-">AB-</option>
                    </select>
                    @error('blood_group')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="urgency" class="block text-sm font-bold uppercase text-ink-700 mb-2">Urgency Level</label>
                    <select
                        id="urgency"
                        name="urgency"
                        class="w-full px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-red-500 focus:border-red-500"
                        required
                    >
                        <option value="Normal">Normal (can wait a week)</option>
                        <option value="High">High (needed within 2-3 days)</option>
                        <option value="Critical">Critical (needed urgently)</option>
                    </select>
                    @error('urgency')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="reason" class="block text-sm font-bold uppercase text-ink-700 mb-2">Reason / Additional Details</label>
                    <textarea
                        id="reason"
                        name="reason"
                        rows="4"
                        placeholder="Why do you need blood? Any special requirements?"
                        class="w-full px-4 py-2 border-2 border-ink-900 rounded-none focus:ring-red-500 focus:border-red-500"
                        required
                    >{{ old('reason') }}</textarea>
                </div>

                <div class="rounded-none border-2 border-ink-900 bg-brass-50 p-4">
                    <p class="text-sm text-ink-700">
                        <strong>Privacy protection:</strong> Your contact information will only be revealed to donors who agree to help, and only with your explicit consent.
                    </p>
                </div>

                <div class="flex gap-4">
                    <button
                        type="submit"
                        class="btn-danger flex-1"
                    >
                        Post Blood Request
                    </button>
                    <a href="{{ route('blood.index') }}" class="btn-outline flex-1 text-center">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
