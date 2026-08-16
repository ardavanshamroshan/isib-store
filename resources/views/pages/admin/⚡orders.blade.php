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
}; ?>

<div class="space-y-6">
    <div>
        <flux:heading size="xl">{{ __('Orders') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Checkout outcomes from the Order module.') }}</flux:text>
    </div>

    <flux:card class="data-table-card">
        <flux:table :paginate="$this->orders" class="data-table" container:class="data-table-scroll">
            <flux:table.columns sticky>
                <flux:table.column class="w-20">{{ __('ID') }}</flux:table.column>
                <flux:table.column class="w-64">{{ __('Customer') }}</flux:table.column>
                <flux:table.column class="w-56">{{ __('Product') }}</flux:table.column>
                <flux:table.column class="w-32" align="end">{{ __('Amount') }}</flux:table.column>
                <flux:table.column class="w-36">{{ __('Status') }}</flux:table.column>
                <flux:table.column class="w-40">{{ __('Payment') }}</flux:table.column>
                <flux:table.column class="w-28" align="end">{{ __('Actions') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->orders as $order)
                    <flux:table.row :key="$order->id">
                        <flux:table.cell variant="strong">#{{ $order->id }}</flux:table.cell>
                        <flux:table.cell class="truncate">{{ $order->user?->email }}</flux:table.cell>
                        <flux:table.cell class="truncate">{{ $order->product?->name }}</flux:table.cell>
                        <flux:table.cell variant="strong" align="end">
                            {{ number_format((float) $order->amount, 2) }}
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" :color="$order->status->getColor()">
                                {{ $order->status->getLabel() }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" :color="$order->payment_status->getColor()">
                                {{ $order->payment_status->getLabel() }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <flux:button size="sm" variant="ghost" wire:click="viewOrder({{ $order->id }})">
                                {{ __('View') }}
                            </flux:button>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="7" class="text-center">{{ __('No orders yet.') }}</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <flux:modal wire:model="showOrderDialog" class="detail-modal">
        @if ($this->viewingOrder)
            <div class="space-y-6">
                <div class="detail-modal-head">
                    <flux:heading size="lg">{{ __('Order #:id', ['id' => $this->viewingOrder->id]) }}</flux:heading>
                    <flux:text size="sm">{{ $this->viewingOrder->created_at?->diffForHumans() }}</flux:text>
                </div>

                <dl class="detail-grid">
                    <div class="detail-item">
                        <dt>{{ __('Customer') }}</dt>
                        <dd>
                            <span class="detail-strong">{{ $this->viewingOrder->user?->name }}</span>
                            <span class="detail-muted">{{ $this->viewingOrder->user?->email }}</span>
                        </dd>
                    </div>

                    <div class="detail-item">
                        <dt>{{ __('Product') }}</dt>
                        <dd><span class="detail-strong">{{ $this->viewingOrder->product?->name }}</span></dd>
                    </div>

                    <div class="detail-item">
                        <dt>{{ __('Amount') }}</dt>
                        <dd><span class="detail-strong">{{ number_format((float) $this->viewingOrder->amount, 2) }}</span></dd>
                    </div>

                    <div class="detail-item">
                        <dt>{{ __('Status') }}</dt>
                        <dd>
                            <flux:badge size="sm" :color="$this->viewingOrder->status->getColor()">
                                {{ $this->viewingOrder->status->getLabel() }}
                            </flux:badge>
                        </dd>
                    </div>

                    <div class="detail-item">
                        <dt>{{ __('Payment') }}</dt>
                        <dd>
                            <flux:badge size="sm" :color="$this->viewingOrder->payment_status->getColor()">
                                {{ $this->viewingOrder->payment_status->getLabel() }}
                            </flux:badge>
                        </dd>
                    </div>

                    <div class="detail-item">
                        <dt>{{ __('Delivery') }}</dt>
                        <dd>
                            <flux:badge size="sm" :color="$this->viewingOrder->delivery_status->getColor()">
                                {{ $this->viewingOrder->delivery_status->getLabel() }}
                            </flux:badge>
                        </dd>
                    </div>

                    <div class="detail-item sm:col-span-2">
                        <dt>{{ __('Idempotency key') }}</dt>
                        <dd><span class="font-mono text-xs">{{ $this->viewingOrder->idempotency_key }}</span></dd>
                    </div>
                </dl>

                <div class="detail-modal-actions">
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
