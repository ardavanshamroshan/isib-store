<?php

namespace Modules\Product\Observers;

use Modules\Product\Models\Product;
use Modules\Product\Services\ProductCatalogService;

/**
 * Keep `products:list` coherent with catalog mutations.
 *
 * `saved` covers create + attribute updates (name/price/stock via `update()`).
 * Stock reductions from checkout use `Product::decrementStock()` because
 * Eloquent `decrement()` does not fire model events.
 */
class ProductObserver
{
    public function __construct(
        private ProductCatalogService $catalog,
    ) {}

    public function saved(Product $product): void
    {
        // Any persisted change (name/price/stock) can make the list stale.
        $this->catalog->forgetList();
    }

    public function deleted(Product $product): void
    {
        $this->catalog->forgetList();
    }
}
