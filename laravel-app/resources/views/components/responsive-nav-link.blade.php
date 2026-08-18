@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-l-4 border-brass-400 text-start text-base font-bold text-ink-900 bg-ink-50 focus:outline-none focus:text-ink-900 focus:bg-ink-100 focus:border-brass-600 transition duration-150 ease-in-out'
            : 'block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-ink-600 hover:text-ink-900 hover:bg-ink-50 hover:border-ink-300 focus:outline-none focus:text-ink-900 focus:bg-ink-50 focus:border-ink-300 transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
