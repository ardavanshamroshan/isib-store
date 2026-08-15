<?php

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Delivery\Models\DeliveryAttempt;
use Modules\Delivery\Services\AdminDeliveryService;

new #[Layout('layouts::admin')] #[Title('Delivery attempts')] class extends Component
{
    use WithPagination;

    public bool $showDeliveryDialog = false;

    public ?int $viewingDeliveryId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', DeliveryAttempt::class);
    }

    #[Computed]
    public function deliveries(): LengthAwarePaginator
    {
        return app(AdminDeliveryService::class)->paginate();
    }

    #[Computed]
    public function viewingDelivery(): ?DeliveryAttempt
    {
        if ($this->viewingDeliveryId === null) {
            return null;
        }

        return app(AdminDeliveryService::class)->findForAdmin($this->viewingDeliveryId);
    }

    public function viewDelivery(int $deliveryId): void
    {
        $delivery = app(AdminDeliveryService::class)->findForAdmin($deliveryId);

        $this->authorize('view', $delivery);

        $this->viewingDeliveryId = $delivery->id;
        $this->showDeliveryDialog = true;
    }

    public function updatedShowDeliveryDialog(bool $value): void
    {
        if (! $value) {
            $this->viewingDeliveryId = null;
            unset($this->viewingDelivery);
        }
    }

    public function statusColor(string $status): string
    {
        return match ($status) {
            'succeeded' => 'green',
            'failed' => 'red',
            default => 'amber',
        };
    }
}; ?>

<div class="space-y-6">
    <div>
        <flux:heading size="xl">{{ __('Delivery attempts') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Retry history managed by the Delivery module.') }}</flux:text>
    </div>

    <flux:card class="space-y-4">
        <flux:table :paginate="$this->deliveries">
            <flux:table.columns>
                <flux:table.column>{{ __('ID') }}</flux:table.column>
                <flux:table.column>{{ __('Order') }}</flux:table.column>
                <flux:table.column>{{ __('Customer') }}</flux:table.column>
                <flux:table.column>{{ __('Attempt') }}</flux:table.column>
                <flux:table.column>{{ __('Status') }}</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->deliveries as $delivery)
                    <flux:table.row :key="$delivery->id">
                        <flux:table.cell>{{ $delivery->id }}</flux:table.cell>
                        <flux:table.cell>#{{ $delivery->order_id }}</flux:table.cell>
                        <flux:table.cell>{{ $delivery->order?->user?->email }}</flux:table.cell>
                        <flux:table.cell>{{ $delivery->attempt_number }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" :color="$this->statusColor($delivery->status->value)">
                                {{ $delivery->status->value }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:button size="sm" variant="ghost" wire:click="viewDelivery({{ $delivery->id }})">
                                {{ __('View') }}
                            </flux:button>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6">{{ __('No delivery attempts yet.') }}</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <flux:modal wire:model="showDeliveryDialog">
        @if ($this->viewingDelivery)
            <div class="space-y-4">
                <flux:heading size="lg">{{ __('Delivery attempt #:id', ['id' => $this->viewingDelivery->id]) }}</flux:heading>

                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <flux:text size="sm">{{ __('Order') }}</flux:text>
                        <flux:heading size="sm">#{{ $this->viewingDelivery->order_id }}</flux:heading>
                    </div>
                    <div>
                        <flux:text size="sm">{{ __('Attempt') }}</flux:text>
                        <flux:heading size="sm">{{ $this->viewingDelivery->attempt_number }}</flux:heading>
                    </div>
                    <div>
                        <flux:text size="sm">{{ __('Status') }}</flux:text>
                        <flux:badge size="sm" :color="$this->statusColor($this->viewingDelivery->status->value)">
                            {{ $this->viewingDelivery->status->value }}
                        </flux:badge>
                    </div>
                    <div>
                        <flux:text size="sm">{{ __('Customer') }}</flux:text>
                        <flux:heading size="sm">{{ $this->viewingDelivery->order?->user?->email }}</flux:heading>
                    </div>
                    <div class="sm:col-span-2">
                        <flux:text size="sm">{{ __('Product') }}</flux:text>
                        <flux:heading size="sm">{{ $this->viewingDelivery->order?->product?->name }}</flux:heading>
                    </div>
                    @if (filled($this->viewingDelivery->error_message))
                        <div class="sm:col-span-2">
                            <flux:text size="sm">{{ __('Error') }}</flux:text>
                            <flux:text>{{ $this->viewingDelivery->error_message }}</flux:text>
                        </div>
                    @endif
                </dl>

                <div class="flex justify-end">
                    <flux:modal.close>
                        <flux:button variant="ghost">{{ __('Close') }}</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        @endif
    </flux:modal>
</div>
