<?php

use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Product\Models\Product;
use Modules\Product\Services\AdminProductService;

new #[Layout('layouts::admin')] #[Title('Products')] class extends Component
{
    use WithPagination;

    public bool $showStockDialog = false;

    public ?int $editingProductId = null;

    #[Validate('required|integer|min:0|max:100000')]
    public int $stock = 0;

    public function mount(): void
    {
        $this->authorize('viewAny', Product::class);
    }

    #[Computed]
    public function products(): LengthAwarePaginator
    {
        return app(AdminProductService::class)->paginate();
    }

    #[Computed]
    public function editingProduct(): ?Product
    {
        if ($this->editingProductId === null) {
            return null;
        }

        return app(AdminProductService::class)->findForAdmin($this->editingProductId);
    }

    public function editStock(int $productId): void
    {
        $product = app(AdminProductService::class)->findForAdmin($productId);

        $this->authorize('update', $product);

        $this->editingProductId = $product->id;
        $this->stock = $product->stock;
        $this->showStockDialog = true;
    }

    public function saveStock(): void
    {
        $product = app(AdminProductService::class)->findForAdmin((int) $this->editingProductId);

        $this->authorize('update', $product);

        $this->validate();

        app(AdminProductService::class)->updateStock($product, $this->stock);

        $this->showStockDialog = false;
        $this->editingProductId = null;
        unset($this->products, $this->editingProduct);

        Flux::toast(variant: 'success', text: __('Inventory updated.'));
    }

    public function updatedShowStockDialog(bool $value): void
    {
        if (! $value) {
            $this->editingProductId = null;
            $this->resetValidation();
            unset($this->editingProduct);
        }
    }
}; ?>

<div class="space-y-6">
    <div class="flex items-center gap-3">
        <div class="flex size-10 items-center justify-center rounded-xl bg-zinc-100 dark:bg-white/10">
            <flux:icon.id-card class="size-6 text-zinc-500 dark:text-zinc-300" />
        </div>

        <div>
            <flux:heading size="xl">{{ __('Products') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Catalog inventory managed by the Product module.') }}</flux:text>
        </div>
    </div>

    <flux:card class="data-table-card">
        <flux:table :paginate="$this->products" class="data-table" container:class="data-table-scroll">
            <flux:table.columns sticky>
                <flux:table.column class="w-20">{{ __('ID') }}</flux:table.column>
                <flux:table.column class="w-80">{{ __('Name') }}</flux:table.column>
                <flux:table.column class="w-40" align="end">{{ __('Price') }}</flux:table.column>
                <flux:table.column class="w-32" align="center">{{ __('Stock') }}</flux:table.column>
                <flux:table.column class="w-44" align="end">{{ __('Actions') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->products as $product)
                    <flux:table.row :key="$product->id">
                        <flux:table.cell variant="strong">#{{ $product->id }}</flux:table.cell>
                        <flux:table.cell variant="strong" class="truncate">
                            <div class="flex items-center gap-2">
                                <flux:icon.id-card variant="mini" class="shrink-0 text-zinc-400" />
                                <span class="truncate">{{ $product->name }}</span>
                            </div>
                        </flux:table.cell>
                        <flux:table.cell align="end">{{ number_format((float) $product->price, 2) }}</flux:table.cell>
                        <flux:table.cell align="center">
                            <flux:badge size="sm" :color="match (true) {
                                $product->stock === 0 => 'red',
                                $product->stock < 5 => 'amber',
                                default => 'green',
                            }">
                                {{ $product->stock === 0 ? __('Out of stock') : $product->stock }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <flux:button size="sm" variant="ghost" wire:click="editStock({{ $product->id }})">
                                {{ __('Update stock') }}
                            </flux:button>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="5" class="text-center">{{ __('No products yet.') }}</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <flux:modal wire:model="showStockDialog" class="detail-modal detail-modal-sm">
        @if ($this->editingProduct)
            <form wire:submit="saveStock" class="space-y-6">
                <div class="detail-modal-head">
                    <flux:heading size="lg">{{ __('Update stock') }}</flux:heading>
                    <flux:text size="sm">{{ $this->editingProduct->name }}</flux:text>
                </div>

                <flux:field>
                    <flux:label>{{ __('Stock') }}</flux:label>
                    <flux:input type="number" min="0" wire:model="stock" />
                    <flux:error name="stock" />
                </flux:field>

                <div class="detail-modal-actions">
                    <flux:modal.close>
                        <flux:button type="button" variant="ghost">{{ __('Close') }}</flux:button>
                    </flux:modal.close>
                    <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
                </div>
            </form>
        @endif
    </flux:modal>
</div>
