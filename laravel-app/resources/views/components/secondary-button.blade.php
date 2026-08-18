<button {{ $attributes->merge(['type' => 'button', 'class' => 'btn btn-outline disabled:opacity-25']) }}>
    {{ $slot }}
</button>
