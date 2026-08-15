@props([
    'alt' => null,
])

<img
    src="/img/isib-logo-512.png"
    alt="{{ $alt ?? config('isib.name') }}"
    {{ $attributes->merge(['class' => 'rounded-lg object-contain']) }}
/>
