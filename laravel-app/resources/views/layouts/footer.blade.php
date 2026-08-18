<footer class="border-t-2 border-ink bg-cream mt-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
                <x-application-logo class="h-9 w-9 text-base" />
                <span class="font-display text-lg font-extrabold tracking-tight text-title">UniLink</span>
            </a>

            <nav class="flex flex-wrap items-center gap-3 text-sm font-display font-semibold">
                <a href="{{ route('clubs.index') }}" class="rounded-full border-2 border-ink bg-white px-4 py-2 transition-all duration-200 hover:shadow-brutal-sm">Clubs</a>
                <a href="{{ route('linkup.index') }}" class="rounded-full border-2 border-ink bg-white px-4 py-2 transition-all duration-200 hover:shadow-brutal-sm">LinkUp</a>
                <a href="{{ route('blood.index') }}" class="rounded-full border-2 border-ink bg-white px-4 py-2 transition-all duration-200 hover:shadow-brutal-sm">Blood</a>
                <a href="{{ route('competitions.index') }}" class="rounded-full border-2 border-ink bg-white px-4 py-2 transition-all duration-200 hover:shadow-brutal-sm">Competitions</a>
            </nav>
        </div>

        <p class="mt-8 text-sm text-ink-500">&copy; {{ date('Y') }} UniLink. Built for campus communities.</p>
    </div>
</footer>
