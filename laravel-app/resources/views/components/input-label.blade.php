@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-display font-semibold text-sm text-title mb-1']) }}>
    {{ $value ?? $slot }}
</label>
