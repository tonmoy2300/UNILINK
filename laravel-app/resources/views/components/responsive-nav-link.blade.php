@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-l-2 border-yellow-500 text-start text-base font-display font-semibold text-title bg-yellow-100 rounded-r-lg focus:outline-none focus:text-title focus:bg-yellow-100 focus:border-coral-500 transition-colors duration-150 ease-in-out'
            : 'block w-full ps-3 pe-4 py-2 border-l-2 border-transparent text-start text-base font-display font-medium text-ink-500 hover:text-title hover:bg-ink-50 hover:border-ink-200 rounded-r-lg focus:outline-none focus:text-title focus:bg-ink-50 focus:border-ink-200 transition-colors duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
