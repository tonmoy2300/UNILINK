<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div class="mb-4 flex items-center justify-center">
        <a href="{{ route('google.redirect') }}" class="inline-flex items-center justify-center rounded-none border-2 border-ink-900 bg-white px-4 py-2 text-sm font-bold uppercase text-ink-900 shadow-brutal-sm hover:bg-brass-50 focus:outline-none focus:ring-2 focus:ring-ink-600 focus:ring-offset-2">
            {{ __('Continue with Google') }}
        </a>
    </div>

    <div class="relative mb-6">
        <div class="absolute inset-0 flex items-center" aria-hidden="true">
            <div class="w-full border-t-2 border-ink-900"></div>
        </div>
        <div class="relative flex justify-center text-sm">
            <span class="bg-white px-2 text-ink-600">{{ __('or sign in with email') }}</span>
        </div>
    </div>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded-none border-2 border-ink-900 text-ink-700 shadow-brutal-sm focus:ring-ink-600" name="remember">
                <span class="ms-2 text-sm text-ink-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="flex items-center justify-end mt-4">
            @if (Route::has('password.request'))
                <a class="underline font-medium text-sm text-ink-600 hover:text-ink-900 rounded-none focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-ink-600" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button class="ms-3">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
