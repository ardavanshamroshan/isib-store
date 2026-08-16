<?php

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Payment\Models\Payment;
use Modules\Payment\Services\AdminPaymentService;

new #[Layout('layouts::admin')] #[Title('Payments')] class extends Component
{
    use WithPagination;

    public bool $showPaymentDialog = false;

    public ?int $viewingPaymentId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Payment::class);
    }

    #[Computed]
    public function payments(): LengthAwarePaginator
    {
        return app(AdminPaymentService::class)->paginate();
    }

    #[Computed]
    public function viewingPayment(): ?Payment
    {
        if ($this->viewingPaymentId === null) {
            return null;
        }

        return app(AdminPaymentService::class)->findForAdmin($this->viewingPaymentId);
    }

    public function viewPayment(int $paymentId): void
    {
        $payment = app(AdminPaymentService::class)->findForAdmin($paymentId);

        $this->authorize('view', $payment);

        $this->viewingPaymentId = $payment->id;
        $this->showPaymentDialog = true;
    }

    public function updatedShowPaymentDialog(bool $value): void
    {
        if (! $value) {
            $this->viewingPaymentId = null;
            unset($this->viewingPayment);
        }
    }
}; ?>

<div class="space-y-6">
    <div>
        <flux:heading size="xl">{{ __('Payments') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Gateway payment records from the Payment module.') }}</flux:text>
    </div>

    <flux:card class="data-table-card">
        <flux:table :paginate="$this->payments" class="data-table" container:class="data-table-scroll">
            <flux:table.columns sticky>
                <flux:table.column class="w-20">{{ __('ID') }}</flux:table.column>
                <flux:table.column class="w-24">{{ __('Order') }}</flux:table.column>
                <flux:table.column class="w-64">{{ __('Customer') }}</flux:table.column>
                <flux:table.column class="w-72">{{ __('Transaction') }}</flux:table.column>
                <flux:table.column class="w-36">{{ __('Status') }}</flux:table.column>
                <flux:table.column class="w-28" align="end">{{ __('Actions') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->payments as $payment)
                    <flux:table.row :key="$payment->id">
                        <flux:table.cell variant="strong">#{{ $payment->id }}</flux:table.cell>
                        <flux:table.cell>#{{ $payment->order_id }}</flux:table.cell>
                        <flux:table.cell class="truncate">{{ $payment->order?->user?->email }}</flux:table.cell>
                        <flux:table.cell class="truncate font-mono text-xs">{{ $payment->transaction_id }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" :color="$payment->status->getColor()">
                                {{ $payment->status->getLabel() }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <flux:button size="sm" variant="ghost" wire:click="viewPayment({{ $payment->id }})">
                                {{ __('View') }}
                            </flux:button>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6" class="text-center">{{ __('No payments yet.') }}</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <flux:modal wire:model="showPaymentDialog" class="detail-modal">
        @if ($this->viewingPayment)
            <div class="space-y-6">
                <div class="detail-modal-head">
                    <flux:heading size="lg">{{ __('Payment #:id', ['id' => $this->viewingPayment->id]) }}</flux:heading>
                    <flux:text size="sm">{{ $this->viewingPayment->created_at?->diffForHumans() }}</flux:text>
                </div>

                <dl class="detail-grid">
                    <div class="detail-item">
                        <dt>{{ __('Order') }}</dt>
                        <dd><span class="detail-strong">#{{ $this->viewingPayment->order_id }}</span></dd>
                    </div>

                    <div class="detail-item">
                        <dt>{{ __('Status') }}</dt>
                        <dd>
                            <flux:badge size="sm" :color="$this->viewingPayment->status->getColor()">
                                {{ $this->viewingPayment->status->getLabel() }}
                            </flux:badge>
                        </dd>
                    </div>

                    <div class="detail-item sm:col-span-2">
                        <dt>{{ __('Transaction ID') }}</dt>
                        <dd><span class="font-mono text-xs">{{ $this->viewingPayment->transaction_id }}</span></dd>
                    </div>

                    <div class="detail-item">
                        <dt>{{ __('Customer') }}</dt>
                        <dd><span class="detail-strong">{{ $this->viewingPayment->order?->user?->email }}</span></dd>
                    </div>

                    <div class="detail-item">
                        <dt>{{ __('Product') }}</dt>
                        <dd><span class="detail-strong">{{ $this->viewingPayment->order?->product?->name }}</span></dd>
                    </div>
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
