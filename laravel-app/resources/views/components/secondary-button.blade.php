<button {{ $attributes->merge(['type' => 'button', 'class' => 'btn bg-white text-ink-900 hover:bg-ink-50 disabled:opacity-25']) }}>
    {{ $slot }}
</button>
