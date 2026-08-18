@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-1 pt-1 border-b-2 border-brass-500 text-sm font-semibold leading-5 text-ink-900 focus:outline-none focus:border-brass-600 transition-colors duration-150 ease-in-out'
            : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium leading-5 text-ink-500 hover:text-ink-900 hover:border-ink-200 focus:outline-none focus:text-ink-900 focus:border-ink-200 transition-colors duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
