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
}; ?>

<div class="space-y-6">
    <div>
        <flux:heading size="xl">{{ __('Delivery attempts') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Retry history managed by the Delivery module.') }}</flux:text>
    </div>

    <flux:card class="data-table-card">
        <flux:table :paginate="$this->deliveries" class="data-table" container:class="data-table-scroll">
            <flux:table.columns sticky>
                <flux:table.column class="w-20">{{ __('ID') }}</flux:table.column>
                <flux:table.column class="w-24">{{ __('Order') }}</flux:table.column>
                <flux:table.column class="w-64">{{ __('Customer') }}</flux:table.column>
                <flux:table.column class="w-28" align="center">{{ __('Attempt') }}</flux:table.column>
                <flux:table.column class="w-36">{{ __('Status') }}</flux:table.column>
                <flux:table.column class="w-28" align="end">{{ __('Actions') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->deliveries as $delivery)
                    <flux:table.row :key="$delivery->id">
                        <flux:table.cell variant="strong">#{{ $delivery->id }}</flux:table.cell>
                        <flux:table.cell>#{{ $delivery->order_id }}</flux:table.cell>
                        <flux:table.cell class="truncate">{{ $delivery->order?->user?->email }}</flux:table.cell>
                        <flux:table.cell align="center">{{ $delivery->attempt_number }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" :color="$delivery->status->getColor()">
                                {{ $delivery->status->getLabel() }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <flux:button size="sm" variant="ghost" wire:click="viewDelivery({{ $delivery->id }})">
                                {{ __('View') }}
                            </flux:button>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6" class="text-center">{{ __('No delivery attempts yet.') }}</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <flux:modal wire:model="showDeliveryDialog" class="detail-modal">
        @if ($this->viewingDelivery)
            <div class="space-y-6">
                <div class="detail-modal-head">
                    <flux:heading size="lg">
                        {{ __('Delivery attempt #:id', ['id' => $this->viewingDelivery->id]) }}
                    </flux:heading>
                    <flux:text size="sm">{{ $this->viewingDelivery->created_at?->diffForHumans() }}</flux:text>
                </div>

                <dl class="detail-grid">
                    <div class="detail-item">
                        <dt>{{ __('Order') }}</dt>
                        <dd><span class="detail-strong">#{{ $this->viewingDelivery->order_id }}</span></dd>
                    </div>

                    <div class="detail-item">
                        <dt>{{ __('Attempt') }}</dt>
                        <dd><span class="detail-strong">{{ $this->viewingDelivery->attempt_number }}</span></dd>
                    </div>

                    <div class="detail-item">
                        <dt>{{ __('Status') }}</dt>
                        <dd>
                            <flux:badge size="sm" :color="$this->viewingDelivery->status->getColor()">
                                {{ $this->viewingDelivery->status->getLabel() }}
                            </flux:badge>
                        </dd>
                    </div>

                    <div class="detail-item">
                        <dt>{{ __('Customer') }}</dt>
                        <dd><span class="detail-strong">{{ $this->viewingDelivery->order?->user?->email }}</span></dd>
                    </div>

                    <div class="detail-item sm:col-span-2">
                        <dt>{{ __('Product') }}</dt>
                        <dd><span class="detail-strong">{{ $this->viewingDelivery->order?->product?->name }}</span></dd>
                    </div>

                    @if (filled($this->viewingDelivery->error_message))
                        <div class="detail-item sm:col-span-2">
                            <dt>{{ __('Error') }}</dt>
                            <dd><span class="detail-error">{{ $this->viewingDelivery->error_message }}</span></dd>
                        </div>
                    @endif
                </dl>

                <div class="detail-modal-actions">
                    <flux:modal.close>
                        <flux:button variant="ghost">{{ __('Close') }}</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        @endif
    </flux:modal>
</div>
