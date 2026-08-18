@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-l-2 border-brass-500 text-start text-base font-semibold text-ink-900 bg-brass-50 rounded-r-lg focus:outline-none focus:text-ink-900 focus:bg-brass-50 focus:border-brass-600 transition-colors duration-150 ease-in-out'
            : 'block w-full ps-3 pe-4 py-2 border-l-2 border-transparent text-start text-base font-medium text-ink-500 hover:text-ink-900 hover:bg-ink-50 hover:border-ink-200 rounded-r-lg focus:outline-none focus:text-ink-900 focus:bg-ink-50 focus:border-ink-200 transition-colors duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
