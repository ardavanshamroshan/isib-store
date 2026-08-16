<?php

namespace Modules\Product\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Order\Models\Order;
use Modules\Product\Database\Factories\ProductFactory;
use Modules\Product\Observers\ProductObserver;
use Modules\Product\Policies\ProductPolicy;
use Modules\Product\Services\ProductCatalogService;

#[Fillable(['name', 'price', 'stock'])]
#[ObservedBy(ProductObserver::class)]
#[UsePolicy(ProductPolicy::class)]
class Product extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Reduce inventory after a successful checkout lock.
     *
     * Eloquent `decrement()` issues a direct UPDATE and does not fire `saved`,
     * so the catalog list must be forgotten explicitly here.
     */
    public function decrementStock(int $amount = 1): void
    {
        $this->decrement('stock', $amount);

        app(ProductCatalogService::class)->forgetList();
    }

    protected static function newFactory(): ProductFactory
    {
        return ProductFactory::new();
    }
}
