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

    public function statusColor(string $status): string
    {
        return match ($status) {
            'succeeded' => 'green',
            'failed' => 'red',
            'refunded' => 'zinc',
            default => 'amber',
        };
    }
}; ?>

<div class="space-y-6">
    <div>
        <flux:heading size="xl">{{ __('Payments') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Gateway payment records from the Payment module.') }}</flux:text>
    </div>

    <flux:card class="space-y-4">
        <flux:table :paginate="$this->payments">
            <flux:table.columns>
                <flux:table.column>{{ __('ID') }}</flux:table.column>
                <flux:table.column>{{ __('Order') }}</flux:table.column>
                <flux:table.column>{{ __('Customer') }}</flux:table.column>
                <flux:table.column>{{ __('Transaction') }}</flux:table.column>
                <flux:table.column>{{ __('Status') }}</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->payments as $payment)
                    <flux:table.row :key="$payment->id">
                        <flux:table.cell>{{ $payment->id }}</flux:table.cell>
                        <flux:table.cell>#{{ $payment->order_id }}</flux:table.cell>
                        <flux:table.cell>{{ $payment->order?->user?->email }}</flux:table.cell>
                        <flux:table.cell class="font-mono text-xs">{{ $payment->transaction_id }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" :color="$this->statusColor($payment->status->value)">
                                {{ $payment->status->value }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:button size="sm" variant="ghost" wire:click="viewPayment({{ $payment->id }})">
                                {{ __('View') }}
                            </flux:button>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6">{{ __('No payments yet.') }}</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <flux:modal wire:model="showPaymentDialog">
        @if ($this->viewingPayment)
            <div class="space-y-4">
                <flux:heading size="lg">{{ __('Payment #:id', ['id' => $this->viewingPayment->id]) }}</flux:heading>

                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <flux:text size="sm">{{ __('Order') }}</flux:text>
                        <flux:heading size="sm">#{{ $this->viewingPayment->order_id }}</flux:heading>
                    </div>
                    <div>
                        <flux:text size="sm">{{ __('Status') }}</flux:text>
                        <flux:badge size="sm" :color="$this->statusColor($this->viewingPayment->status->value)">
                            {{ $this->viewingPayment->status->value }}
                        </flux:badge>
                    </div>
                    <div class="sm:col-span-2">
                        <flux:text size="sm">{{ __('Transaction ID') }}</flux:text>
                        <flux:text class="font-mono text-xs">{{ $this->viewingPayment->transaction_id }}</flux:text>
                    </div>
                    <div class="sm:col-span-2">
                        <flux:text size="sm">{{ __('Customer') }}</flux:text>
                        <flux:heading size="sm">{{ $this->viewingPayment->order?->user?->email }}</flux:heading>
                    </div>
                    <div class="sm:col-span-2">
                        <flux:text size="sm">{{ __('Product') }}</flux:text>
                        <flux:heading size="sm">{{ $this->viewingPayment->order?->product?->name }}</flux:heading>
                    </div>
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
