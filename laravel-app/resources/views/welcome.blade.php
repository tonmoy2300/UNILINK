<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>UniLink - Connect With Your Campus</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-ink-50 font-sans text-ink-800 antialiased">

    <nav class="border-b-2 border-ink-900 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
            <div class="flex items-center gap-2">
                <div class="flex h-9 w-9 items-center justify-center rounded-none border-2 border-ink-900 bg-ink-900 font-display font-bold text-brass-400">UL</div>
                <span class="font-display text-lg font-extrabold uppercase tracking-tight text-ink-900">UniLink</span>
            </div>
            <div class="flex items-center gap-3 text-sm">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-primary">Go to Feed</a>
                @else
                    <a href="{{ route('login') }}" class="btn-outline">Log in</a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="btn-primary">Sign up</a>
                    @endif
                @endauth
            </div>
        </div>
    </nav>

    <header class="border-b-2 border-ink-900 bg-brass-400">
        <div class="mx-auto max-w-4xl px-6 py-20 text-center">
            <span class="pill-accent">For BUBT students</span>
            <h1 class="mt-4 font-display text-4xl font-extrabold uppercase tracking-tight text-ink-900 sm:text-6xl">
                One place to find your people on campus
            </h1>
            <p class="mx-auto mt-4 max-w-2xl text-lg font-medium text-ink-800">
                Share updates, join clubs, organize study groups, request blood donors and
                run competitions &mdash; all in one place built for your university.
            </p>
            <div class="mt-8 flex justify-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-primary px-6 py-3 text-base">Open UniLink</a>
                @else
                    <a href="{{ route('register') }}" class="btn-primary px-6 py-3 text-base">Create an account</a>
                    <a href="{{ route('login') }}" class="btn-outline px-6 py-3 text-base bg-white">Log in</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-6 py-16">
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <div class="card p-6">
                <div class="pill-brand mb-4">Feed</div>
                <h3 class="text-lg font-bold uppercase text-ink-900">Campus feed</h3>
                <p class="mt-2 text-sm text-ink-600">Post updates, react and comment on what's happening around campus.</p>
            </div>
            <div class="card p-6">
                <div class="pill-brand mb-4">Clubs</div>
                <h3 class="text-lg font-bold uppercase text-ink-900">Clubs & communities</h3>
                <p class="mt-2 text-sm text-ink-600">Join clubs, request membership and keep up with club events and posts.</p>
            </div>
            <div class="card p-6">
                <div class="pill-brand mb-4">LinkUp</div>
                <h3 class="text-lg font-bold uppercase text-ink-900">Study groups & hangouts</h3>
                <p class="mt-2 text-sm text-ink-600">Post a request to find study partners, teammates or hangout buddies.</p>
            </div>
            <div class="card p-6">
                <div class="pill-brand mb-4">Blood</div>
                <h3 class="text-lg font-bold uppercase text-ink-900">Blood donor network</h3>
                <p class="mt-2 text-sm text-ink-600">Request or respond to urgent blood donation needs on campus.</p>
            </div>
            <div class="card p-6">
                <div class="pill-brand mb-4">Competitions</div>
                <h3 class="text-lg font-bold uppercase text-ink-900">Competitions & events</h3>
                <p class="mt-2 text-sm text-ink-600">Host competitions, take applications and track who's joining.</p>
            </div>
            <div class="card p-6">
                <div class="pill-brand mb-4">Profile</div>
                <h3 class="text-lg font-bold uppercase text-ink-900">Your profile</h3>
                <p class="mt-2 text-sm text-ink-600">Show your department, batch, interests and activity across UniLink.</p>
            </div>
        </div>
    </main>

    <footer class="border-t-2 border-ink-900 bg-ink-900 py-8 text-center text-sm font-bold uppercase tracking-wide text-brass-400">
        &copy; {{ date('Y') }} UniLink
    </footer>

</body>
</html>
