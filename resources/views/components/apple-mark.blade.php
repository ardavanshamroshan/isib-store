@props([
    'alt' => null,
])

<img
    src="/img/apple-logo.svg"
    alt="{{ $alt ?? __('Apple') }}"
    loading="lazy"
    {{ $attributes->except('mark')->merge(['class' => 'object-contain opacity-90 dark:invert']) }}
/>
