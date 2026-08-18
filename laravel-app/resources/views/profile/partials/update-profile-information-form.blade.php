<section>
    <header>
        <h2 class="font-display font-extrabold uppercase tracking-tight text-lg text-ink-900">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-ink-600">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div class="flex items-center gap-4">
            <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}" class="w-16 h-16 rounded-full object-cover border-2 border-ink-900">
            <div class="flex-1">
                <x-input-label for="profile_photo" :value="__('Profile Photo')" />
                <input id="profile_photo" name="profile_photo" type="file" accept="image/png,image/jpeg,image/webp" class="mt-1 block w-full text-sm" />
                <x-input-error class="mt-2" :messages="$errors->get('profile_photo')" />
            </div>
        </div>

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="username" :value="__('Username')" />
            <x-text-input id="username" name="username" type="text" class="mt-1 block w-full" :value="old('username', $user->username)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('username')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="bio" :value="__('Bio')" />
            <textarea id="bio" name="bio" rows="3" class="mt-1 block w-full border-2 border-ink-900 focus:border-ink-900 focus:ring-brass-400 rounded-none shadow-brutal-sm">{{ old('bio', $user->bio) }}</textarea>
            <x-input-error class="mt-2" :messages="$errors->get('bio')" />
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <x-input-label for="department" :value="__('Department')" />
                <x-text-input id="department" name="department" type="text" class="mt-1 block w-full" :value="old('department', $user->department)" />
                <x-input-error class="mt-2" :messages="$errors->get('department')" />
            </div>
            <div>
                <x-input-label for="batch_year" :value="__('Batch Year')" />
                <x-text-input id="batch_year" name="batch_year" type="number" class="mt-1 block w-full" :value="old('batch_year', $user->batch_year)" />
                <x-input-error class="mt-2" :messages="$errors->get('batch_year')" />
            </div>
            <div>
                <x-input-label for="phone" :value="__('Phone')" />
                <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full" :value="old('phone', $user->phone)" />
                <x-input-error class="mt-2" :messages="$errors->get('phone')" />
            </div>
            <div>
                <x-input-label for="blood_group" :value="__('Blood Group')" />
                <select id="blood_group" name="blood_group" class="mt-1 block w-full border-2 border-ink-900 focus:border-ink-900 focus:ring-brass-400 rounded-none shadow-brutal-sm">
                    <option value="">-</option>
                    @foreach (['O+','O-','A+','A-','B+','B-','AB+','AB-'] as $group)
                        <option value="{{ $group }}" @selected(old('blood_group', $user->blood_group) === $group)>{{ $group }}</option>
                    @endforeach
                </select>
                <x-input-error class="mt-2" :messages="$errors->get('blood_group')" />
            </div>
        </div>

        @php $selectedInterests = old('interests', $user->interests->pluck('id')->all()); @endphp
        <div>
            <x-input-label :value="__('Interests')" />
            <div class="mt-2 grid grid-cols-2 sm:grid-cols-3 gap-2">
                @foreach ($interests as $interest)
                    <label class="flex items-center gap-2 text-sm text-ink-700">
                        <input
                            type="checkbox"
                            name="interests[]"
                            value="{{ $interest->id }}"
                            class="rounded-none border-2 border-ink-900"
                            @checked(in_array($interest->id, $selectedInterests))
                        >
                        {{ $interest->name }}
                    </label>
                @endforeach
            </div>
            <x-input-error class="mt-2" :messages="$errors->get('interests')" />
        </div>

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-ink-900">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-ink-600 hover:text-ink-900 rounded-none focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brass-400">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-ink-600"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
