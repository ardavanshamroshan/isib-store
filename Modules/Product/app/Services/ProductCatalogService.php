<?php

namespace Modules\Product\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Modules\Product\Models\Product;

/**
 * Read-side catalog listing with Redis-backed cache.
 *
 * Cached: browse-friendly product rows for GET /api/products (`products:list`).
 * Not cached here (and must never be): inventory truth for checkout, payment
 * status, or any decision that can oversell / lose money if stale.
 */
class ProductCatalogService
{
    /**
     * Stable key so ops can inspect/flush it without guessing.
     */
    public const LIST_CACHE_KEY = 'products:list';

    /**
     * Safety TTL if an invalidation path is ever missed. Writes still forget
     * the key immediately via ProductObserver.
     */
    private const LIST_TTL_SECONDS = 3600;

    /**
     * @return Collection<int, Product>
     */
    public function list(): Collection
    {
        // Catalog browsing is read-heavy and tolerates short-lived staleness.
        // Checkout must NOT call this — it locks `products` and reads live stock.
        return Cache::remember(
            self::LIST_CACHE_KEY,
            self::LIST_TTL_SECONDS,
            fn (): Collection => Product::query()
                ->orderBy('id')
                ->get(['id', 'name', 'price', 'stock', 'created_at', 'updated_at']),
        );
    }

    /**
     * Drop the catalog list after create / update / stock change / delete.
     */
    public function forgetList(): void
    {
        Cache::forget(self::LIST_CACHE_KEY);
    }
}
