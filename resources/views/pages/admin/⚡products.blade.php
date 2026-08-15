<?php

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Product\Models\Product;
use Modules\Product\Services\AdminProductService;

new #[Layout('layouts::admin')] #[Title('Products')] class extends Component
{
    use WithPagination;

    public function mount(): void
    {
        $this->authorize('viewAny', Product::class);
    }

    #[Computed]
    public function products(): LengthAwarePaginator
    {
        return app(AdminProductService::class)->paginate();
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

    <flux:card class="space-y-4">
        <flux:table :paginate="$this->products">
            <flux:table.columns>
                <flux:table.column>{{ __('ID') }}</flux:table.column>
                <flux:table.column>{{ __('Name') }}</flux:table.column>
                <flux:table.column>{{ __('Price') }}</flux:table.column>
                <flux:table.column>{{ __('Stock') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->products as $product)
                    <flux:table.row :key="$product->id">
                        <flux:table.cell>{{ $product->id }}</flux:table.cell>
                        <flux:table.cell variant="strong">
                            <div class="flex items-center gap-2">
                                <flux:icon.id-card variant="mini" class="text-zinc-400" />
                                {{ $product->name }}
                            </div>
                        </flux:table.cell>
                        <flux:table.cell>{{ number_format((float) $product->price, 2) }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" :color="$product->stock < 5 ? 'amber' : 'zinc'">
                                {{ $product->stock }}
                            </flux:badge>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="4">{{ __('No products yet.') }}</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>
</div>
