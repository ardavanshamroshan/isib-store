@props([
    'frame' => true,
    'size' => 'size-12',
])

@php
    $icons = \App\Support\DockIcons::all();

    $frameClasses = $frame
        ? 'rounded-2xl border border-zinc-200 bg-white/60 px-4 py-3 backdrop-blur dark:border-white/10 dark:bg-white/5'
        : '';
@endphp

@if ($icons->isNotEmpty())
    <div
        {{ $attributes->merge(['class' => trim('overflow-hidden '.$frameClasses)]) }}
        dir="ltr"
    >
        <div class="[mask-image:linear-gradient(to_right,transparent,black_12%,black_88%,transparent)]">
            <div class="dock-marquee flex w-max items-end gap-4">
                @foreach ($icons->concat($icons) as $index => $icon)
                    <img
                        src="{{ $icon['path'] }}"
                        alt="{{ $icon['name'] }}"
                        title="{{ $icon['name'] }}"
                        loading="lazy"
                        draggable="false"
                        aria-hidden="{{ $index >= $icons->count() ? 'true' : 'false' }}"
                        class="{{ $size }} shrink-0 select-none object-contain opacity-70"
                    />
                @endforeach
            </div>
        </div>
    </div>
@endif
