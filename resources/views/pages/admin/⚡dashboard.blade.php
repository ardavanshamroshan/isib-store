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
            <flux:text size="sm">{{ __('Total orders, pending work, and failed deliveries.') }}</flux:text>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <flux:card class="space-y-3">
            <div class="flex items-center justify-between">
                <flux:text size="sm">{{ __('Total orders') }}</flux:text>
                <flux:icon.shopping-bag class="size-6 text-zinc-400" />
            </div>
            <flux:heading size="xl">{{ number_format($this->stats['total_orders']) }}</flux:heading>
        </flux:card>

        <flux:card class="space-y-3">
            <div class="flex items-center justify-between">
                <flux:text size="sm">{{ __('Pending orders') }}</flux:text>
                <flux:icon.clock class="size-6 text-zinc-400" />
            </div>
            <flux:heading size="xl">{{ number_format($this->stats['pending_orders']) }}</flux:heading>
        </flux:card>

        <flux:card class="space-y-3">
            <div class="flex items-center justify-between">
                <flux:text size="sm">{{ __('Failed deliveries') }}</flux:text>
                <flux:icon.exclamation-triangle class="size-6 text-zinc-400" />
            </div>
            <flux:heading size="xl">{{ number_format($this->stats['failed_deliveries']) }}</flux:heading>
        </flux:card>
    </div>
</div>
