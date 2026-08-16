@php
    $developerItems = [
        [
            'label' => __('Business logs'),
            'href' => route('admin.logs'),
            'icon' => 'document-text',
            'external' => false,
            'current' => request()->routeIs('admin.logs*'),
        ],
        [
            'label' => __('API documentation'),
            'href' => config('isib.links.api_docs'),
            'icon' => 'postman',
            'external' => true,
        ],
        [
            'label' => __('Guide'),
            'href' => config('isib.links.guide'),
            'icon' => 'book-open',
            'external' => false,
            'current' => request()->routeIs('admin.docs*'),
        ],
        [
            'label' => __('GitHub repository'),
            'href' => config('isib.links.github'),
            'icon' => 'github',
            'external' => true,
            'show_release' => true,
        ],
    ];
@endphp

@if (auth()->user()?->isAdmin())
    <flux:sidebar.nav {{ $attributes }} data-test="developer-nav">
        <flux:sidebar.group :heading="__('Developers')" class="grid">
            @foreach ($developerItems as $item)
                <flux:sidebar.item
                    :icon="$item['icon']"
                    :href="$item['href']"
                    :current="$item['current'] ?? false"
                    :icon-trailing="$item['external'] ? 'arrow-up-left' : null"
                    :target="$item['external'] ? '_blank' : null"
                    :rel="$item['external'] ? 'noopener noreferrer' : null"
                    class="gap-2 overflow-hidden whitespace-nowrap [&_[data-content]]:overflow-visible [&_[data-content]]:text-clip"
                >
                    <span class="flex items-baseline gap-1.5 whitespace-nowrap">
                        {{ $item['label'] }}

                        @if ($item['show_release'] ?? false)
                            <span class="font-mono text-[11px] font-normal text-zinc-500 dark:text-zinc-400">
                                v{{ config('isib.version') }}
                            </span>
                        @endif
                    </span>
                </flux:sidebar.item>
            @endforeach
        </flux:sidebar.group>
    </flux:sidebar.nav>
@endif
