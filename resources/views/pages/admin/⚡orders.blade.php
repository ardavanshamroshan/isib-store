<?php

use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Order\Actions\CancelOrderAction;
use Modules\Order\Actions\RefundOrderAction;
use Modules\Order\Enums\OrderDeliveryStatus;
use Modules\Order\Enums\OrderPaymentStatus;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Modules\Order\Services\AdminOrderService;

new #[Layout('layouts::admin')] #[Title('Orders')] class extends Component
{
    use WithPagination;

    public bool $showOrderDialog = false;

    public ?int $viewingOrderId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Order::class);
    }

    #[Computed]
    public function orders(): LengthAwarePaginator
    {
        return app(AdminOrderService::class)->paginate();
    }

    #[Computed]
    public function viewingOrder(): ?Order
    {
        if ($this->viewingOrderId === null) {
            return null;
        }

        return app(AdminOrderService::class)->findForAdmin($this->viewingOrderId);
    }

    public function viewOrder(int $orderId): void
    {
        $order = app(AdminOrderService::class)->findForAdmin($orderId);

        $this->authorize('view', $order);

        $this->viewingOrderId = $order->id;
        $this->showOrderDialog = true;
    }

    public function cancelOrder(): void
    {
        $order = app(AdminOrderService::class)->findForAdmin((int) $this->viewingOrderId);

        $this->authorize('cancel', $order);

        app(CancelOrderAction::class)->handle($order);

        unset($this->orders, $this->viewingOrder);

        Flux::toast(variant: 'success', text: __('Order cancelled.'));
    }

    public function refundOrder(): void
    {
        $order = app(AdminOrderService::class)->findForAdmin((int) $this->viewingOrderId);

        $this->authorize('refund', $order);

        app(RefundOrderAction::class)->handle($order);

        unset($this->orders, $this->viewingOrder);

        Flux::toast(variant: 'success', text: __('Order refunded.'));
    }

    public function updatedShowOrderDialog(bool $value): void
    {
        if (! $value) {
            $this->viewingOrderId = null;
            unset($this->viewingOrder);
        }
    }

    public function statusColor(string $status): string
    {
        return match ($status) {
            'completed', 'paid', 'delivered' => 'green',
            'failed', 'cancelled' => 'red',
            'processing' => 'blue',
            'refunded' => 'zinc',
            default => 'amber',
        };
    }
}; ?>

<div class="space-y-6">
    <div>
        <flux:heading size="xl">{{ __('Orders') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Checkout outcomes from the Order module.') }}</flux:text>
    </div>

    <flux:card class="space-y-4">
        <flux:table :paginate="$this->orders">
            <flux:table.columns>
                <flux:table.column>{{ __('ID') }}</flux:table.column>
                <flux:table.column>{{ __('Customer') }}</flux:table.column>
                <flux:table.column>{{ __('Product') }}</flux:table.column>
                <flux:table.column>{{ __('Amount') }}</flux:table.column>
                <flux:table.column>{{ __('Status') }}</flux:table.column>
                <flux:table.column>{{ __('Payment') }}</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->orders as $order)
                    <flux:table.row :key="$order->id">
                        <flux:table.cell>{{ $order->id }}</flux:table.cell>
                        <flux:table.cell>{{ $order->user?->email }}</flux:table.cell>
                        <flux:table.cell>{{ $order->product?->name }}</flux:table.cell>
                        <flux:table.cell variant="strong">{{ number_format((float) $order->amount, 2) }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" :color="$this->statusColor($order->status->value)">
                                {{ $order->status->value }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" :color="$this->statusColor($order->payment_status->value)">
                                {{ $order->payment_status->value }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:button size="sm" variant="ghost" wire:click="viewOrder({{ $order->id }})">
                                {{ __('View') }}
                            </flux:button>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="7">{{ __('No orders yet.') }}</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <flux:modal wire:model="showOrderDialog" class="max-w-lg">
        @if ($this->viewingOrder)
            <div class="space-y-4">
                <flux:heading size="lg">{{ __('Order #:id', ['id' => $this->viewingOrder->id]) }}</flux:heading>

                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <flux:text size="sm">{{ __('Customer') }}</flux:text>
                        <flux:heading size="sm">{{ $this->viewingOrder->user?->name }}</flux:heading>
                        <flux:text>{{ $this->viewingOrder->user?->email }}</flux:text>
                    </div>
                    <div>
                        <flux:text size="sm">{{ __('Product') }}</flux:text>
                        <flux:heading size="sm">{{ $this->viewingOrder->product?->name }}</flux:heading>
                    </div>
                    <div>
                        <flux:text size="sm">{{ __('Amount') }}</flux:text>
                        <flux:heading size="sm">{{ number_format((float) $this->viewingOrder->amount, 2) }}</flux:heading>
                    </div>
                    <div>
                        <flux:text size="sm">{{ __('Status') }}</flux:text>
                        <flux:badge size="sm" :color="$this->statusColor($this->viewingOrder->status->value)">
                            {{ $this->viewingOrder->status->value }}
                        </flux:badge>
                    </div>
                    <div>
                        <flux:text size="sm">{{ __('Payment') }}</flux:text>
                        <flux:badge size="sm" :color="$this->statusColor($this->viewingOrder->payment_status->value)">
                            {{ $this->viewingOrder->payment_status->value }}
                        </flux:badge>
                    </div>
                    <div>
                        <flux:text size="sm">{{ __('Delivery') }}</flux:text>
                        <flux:badge size="sm" :color="$this->statusColor($this->viewingOrder->delivery_status->value)">
                            {{ $this->viewingOrder->delivery_status->value }}
                        </flux:badge>
                    </div>
                    <div class="sm:col-span-2">
                        <flux:text size="sm">{{ __('Idempotency key') }}</flux:text>
                        <flux:text class="font-mono text-xs">{{ $this->viewingOrder->idempotency_key }}</flux:text>
                    </div>
                </dl>

                <div class="flex flex-wrap justify-end gap-2">
                    @if (
                        $this->viewingOrder->status !== OrderStatus::Cancelled
                        && $this->viewingOrder->delivery_status !== OrderDeliveryStatus::Delivered
                    )
                        <flux:button
                            variant="danger"
                            wire:click="cancelOrder"
                            wire:confirm="{{ __('Cancel this order?') }}"
                        >
                            {{ __('Cancel order') }}
                        </flux:button>
                    @endif

                    @if ($this->viewingOrder->payment_status === OrderPaymentStatus::Paid)
                        <flux:button
                            variant="filled"
                            wire:click="refundOrder"
                            wire:confirm="{{ __('Refund this order?') }}"
                        >
                            {{ __('Refund order') }}
                        </flux:button>
                    @endif

                    <flux:modal.close>
                        <flux:button variant="ghost">{{ __('Close') }}</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        @endif
    </flux:modal>
</div>
