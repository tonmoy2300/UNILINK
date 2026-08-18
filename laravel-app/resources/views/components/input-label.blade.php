@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-bold text-sm uppercase tracking-wide text-ink-900']) }}>
    {{ $value ?? $slot }}
</label>
