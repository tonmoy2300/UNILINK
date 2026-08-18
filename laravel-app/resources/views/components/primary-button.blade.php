<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn bg-ink-900 text-white hover:bg-ink-800']) }}>
    {{ $slot }}
</button>
