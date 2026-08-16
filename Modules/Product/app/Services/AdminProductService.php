<?php

namespace Modules\Product\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Product\Models\Product;

class AdminProductService
{
    /**
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return Product::query()
            ->latest('id')
            ->paginate($perPage);
    }

    public function findForAdmin(int $productId): Product
    {
        return Product::query()->findOrFail($productId);
    }

    /**
     * Set absolute stock for admin inventory edits.
     * Model `saved` fires → ProductObserver clears products:list cache.
     */
    public function updateStock(Product $product, int $stock): Product
    {
        $product->update(['stock' => $stock]);

        return $product->refresh();
    }

    public function count(): int
    {
        return Product::query()->count();
    }

    public function lowStockCount(int $threshold = 5): int
    {
        return Product::query()
            ->where('stock', '<', $threshold)
            ->count();
    }
}
