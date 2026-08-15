<?php

use App\Services\Admin\DashboardStatsService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Dashboard')] class extends Component
{
    #[Computed]
    public function stats(): array
    {
        return app(DashboardStatsService::class)->summary();
    }
}; ?>

<div class="space-y-6">
    <div class="flex items-center gap-3">
        <flux:icon.fingerprint class="size-6 text-zinc-400" />

        <div>
            <flux:heading size="lg">{{ __('Admin panel') }}</flux:heading>
            <flux:text size="sm">{{ __('Sales panel for Apple accounts and application subscriptions.') }}</flux:text>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <flux:card class="space-y-3">
            <div class="flex items-center justify-between">
                <flux:text size="sm">{{ __('Apple accounts') }}</flux:text>
                <flux:icon.id-card class="size-6 text-zinc-400" />
            </div>
            <flux:heading size="xl">{{ number_format($this->stats['products']) }}</flux:heading>
        </flux:card>

        <flux:card class="space-y-3">
            <div class="flex items-center justify-between">
                <flux:text size="sm">{{ __('Orders') }}</flux:text>
                <flux:icon.shopping-bag class="size-6 text-zinc-400" />
            </div>
            <flux:heading size="xl">{{ number_format($this->stats['orders']) }}</flux:heading>
        </flux:card>

        <flux:card class="space-y-3">
            <div class="flex items-center justify-between">
                <flux:text size="sm">{{ __('Payments') }}</flux:text>
                <flux:icon.credit-card class="size-6 text-zinc-400" />
            </div>
            <flux:heading size="xl">{{ number_format($this->stats['payments']) }}</flux:heading>
        </flux:card>

        <flux:card class="space-y-3">
            <div class="flex items-center justify-between">
                <flux:text size="sm">{{ __('Low stock') }}</flux:text>
                <flux:icon.exclamation-triangle class="size-6 text-zinc-400" />
            </div>
            <flux:heading size="xl">{{ number_format($this->stats['low_stock']) }}</flux:heading>
            <flux:badge size="sm" color="amber">{{ __('Under 5 units') }}</flux:badge>
        </flux:card>
    </div>

</div>
