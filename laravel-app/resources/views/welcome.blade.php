<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>UniLink - Connect With Your Campus</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;500;600;700;800&family=Cabin:wght@400;500;600;700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream font-sans text-title antialiased">

    <nav class="sticky top-0 z-40 border-b-2 border-ink bg-cream">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
            <div class="flex items-center gap-2 rounded-full border border-ink bg-white pl-2 pr-4 py-1.5">
                <div class="flex h-9 w-9 items-center justify-center rounded-full border-2 border-ink bg-yellow-500 font-display font-bold text-title">UL</div>
                <span class="font-display text-lg font-extrabold tracking-tight text-title">UniLink</span>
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

    <header class="border-b-2 border-ink bg-cream overflow-hidden">
        <div class="mx-auto max-w-6xl px-6 py-16 sm:py-24 grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
            <div>
                <span class="pill-accent">For BUBT students</span>
                <h1 class="mt-5 font-display font-extrabold uppercase tracking-tight text-heading leading-[0.95] text-[clamp(2.5rem,6vw,5.5rem)]" style="letter-spacing:-0.02em;">
                    One place<br>to find your<br>people
                </h1>
                <p class="mt-6 max-w-xl text-lg text-body">
                    Share updates, join clubs, organize study groups, request blood donors and
                    run competitions &mdash; all in one place built for your university.
                </p>
                <div class="mt-8 flex flex-wrap gap-4">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn-primary px-8 text-base">Open UniLink</a>
                    @else
                        <a href="{{ route('register') }}" class="btn-primary px-8 text-base">Create an account</a>
                        <a href="{{ route('login') }}" class="btn-outline text-base">Log in</a>
                    @endauth
                </div>
            </div>

            <div class="relative mx-auto w-full max-w-md aspect-square" aria-hidden="true">
                <div class="absolute inset-4 rounded-xl2 border-2 border-ink bg-pink-300 shadow-brutal-lg"></div>
                <div class="absolute top-2 left-6 w-28 h-28 rounded-full border-2 border-ink bg-yellow-500 shadow-brutal"></div>
                <div class="absolute bottom-6 right-2 w-24 h-24 rounded-xl2 border-2 border-ink bg-blue-400 shadow-brutal rotate-6"></div>
                <div class="absolute bottom-16 left-0 w-20 h-20 rounded-full border-2 border-ink bg-green-400 shadow-brutal-sm"></div>
                <div class="absolute top-10 right-6 rounded-full border-2 border-ink bg-white px-4 py-2 font-display font-bold text-sm shadow-brutal -rotate-6">
                    Clubs
                </div>
                <div class="absolute bottom-10 left-10 rounded-full border-2 border-ink bg-white px-4 py-2 font-display font-bold text-sm shadow-brutal rotate-3">
                    LinkUp
                </div>
                <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 rounded-xl2 border-2 border-ink bg-white px-6 py-4 font-display font-extrabold text-2xl shadow-brutal-lg">
                    UL
                </div>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-6 py-16 sm:py-20">
        <h2 class="font-display font-bold text-heading text-3xl sm:text-4xl mb-10">Everything campus life needs</h2>
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <div class="card">
                <div class="pill-brand mb-4">Feed</div>
                <h3 class="text-xl font-display font-bold text-heading">Campus feed</h3>
                <p class="mt-2 text-sm text-body">Post updates, react and comment on what's happening around campus.</p>
            </div>
            <div class="card">
                <div class="pill-brand mb-4">Clubs</div>
                <h3 class="text-xl font-display font-bold text-heading">Clubs & communities</h3>
                <p class="mt-2 text-sm text-body">Join clubs, request membership and keep up with club events and posts.</p>
            </div>
            <div class="card">
                <div class="pill-brand mb-4">LinkUp</div>
                <h3 class="text-xl font-display font-bold text-heading">Study groups & hangouts</h3>
                <p class="mt-2 text-sm text-body">Post a request to find study partners, teammates or hangout buddies.</p>
            </div>
            <div class="card">
                <div class="pill-brand mb-4">Blood</div>
                <h3 class="text-xl font-display font-bold text-heading">Blood donor network</h3>
                <p class="mt-2 text-sm text-body">Request or respond to urgent blood donation needs on campus.</p>
            </div>
            <div class="card">
                <div class="pill-brand mb-4">Competitions</div>
                <h3 class="text-xl font-display font-bold text-heading">Competitions & events</h3>
                <p class="mt-2 text-sm text-body">Host competitions, take applications and track who's joining.</p>
            </div>
            <div class="card">
                <div class="pill-brand mb-4">Profile</div>
                <h3 class="text-xl font-display font-bold text-heading">Your profile</h3>
                <p class="mt-2 text-sm text-body">Show your department, batch, interests and activity across UniLink.</p>
            </div>
        </div>
    </main>

    <footer class="border-t-2 border-ink bg-cream">
        <div class="mx-auto max-w-6xl px-6 py-10">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">
                <div class="flex items-center gap-2">
                    <div class="flex h-9 w-9 items-center justify-center rounded-full border-2 border-ink bg-yellow-500 font-display font-bold text-title">UL</div>
                    <span class="font-display text-lg font-extrabold tracking-tight text-title">UniLink</span>
                </div>
                <nav class="flex flex-wrap items-center gap-3 text-sm font-display font-semibold">
                    @auth
                        <a href="{{ route('clubs.index') }}" class="rounded-full border-2 border-ink bg-white px-4 py-2 transition-all duration-200 hover:shadow-brutal-sm">Clubs</a>
                        <a href="{{ route('linkup.index') }}" class="rounded-full border-2 border-ink bg-white px-4 py-2 transition-all duration-200 hover:shadow-brutal-sm">LinkUp</a>
                        <a href="{{ route('blood.index') }}" class="rounded-full border-2 border-ink bg-white px-4 py-2 transition-all duration-200 hover:shadow-brutal-sm">Blood</a>
                        <a href="{{ route('competitions.index') }}" class="rounded-full border-2 border-ink bg-white px-4 py-2 transition-all duration-200 hover:shadow-brutal-sm">Competitions</a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-full border-2 border-ink bg-white px-4 py-2 transition-all duration-200 hover:shadow-brutal-sm">Log in</a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="rounded-full border-2 border-ink bg-white px-4 py-2 transition-all duration-200 hover:shadow-brutal-sm">Sign up</a>
                        @endif
                    @endauth
                </nav>
            </div>
            <p class="mt-8 text-sm text-ink-500">&copy; {{ date('Y') }} UniLink. Built for campus communities.</p>
        </div>
    </footer>

</body>
</html>
