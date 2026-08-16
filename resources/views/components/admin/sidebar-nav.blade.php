@php
    $storeItems = [
        [
            'label' => __('Products'),
            'route' => 'admin.products',
            'icon' => 'cube',
            'match' => 'admin.products*',
        ],
        [
            'label' => __('Orders'),
            'route' => 'admin.orders',
            'icon' => 'shopping-bag',
            'match' => 'admin.orders*',
        ],
    ];

    $fulfillmentItems = [
        [
            'label' => __('Payments'),
            'route' => 'admin.payments',
            'icon' => 'credit-card',
            'match' => 'admin.payments*',
        ],
        [
            'label' => __('Delivery attempts'),
            'route' => 'admin.deliveries',
            'icon' => 'truck',
            'match' => 'admin.deliveries*',
        ],
    ];
@endphp

@if (auth()->user()?->isAdmin())
    <flux:sidebar.nav class="gap-4">
        <flux:sidebar.item
            icon="home"
            :href="route('dashboard')"
            :current="request()->routeIs('dashboard')"
            wire:navigate
        >
            {{ __('Dashboard') }}
        </flux:sidebar.item>

        <flux:sidebar.group :heading="__('Store & orders')" class="grid">
            @foreach ($storeItems as $item)
                <flux:sidebar.item
                    :icon="$item['icon']"
                    :href="route($item['route'])"
                    :current="request()->routeIs($item['match'])"
                    wire:navigate
                >
                    {{ $item['label'] }}
                </flux:sidebar.item>
            @endforeach
        </flux:sidebar.group>

        <flux:sidebar.group :heading="__('Payment & delivery')" class="grid">
            @foreach ($fulfillmentItems as $item)
                <flux:sidebar.item
                    :icon="$item['icon']"
                    :href="route($item['route'])"
                    :current="request()->routeIs($item['match'])"
                    wire:navigate
                >
                    {{ $item['label'] }}
                </flux:sidebar.item>
            @endforeach
        </flux:sidebar.group>
    </flux:sidebar.nav>
@endif
