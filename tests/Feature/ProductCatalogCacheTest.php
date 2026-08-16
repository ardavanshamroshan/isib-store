<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Order\Exceptions\InsufficientStockException;
use Modules\Order\Services\CheckoutService;
use Modules\Product\Models\Product;
use Modules\Product\Services\ProductCatalogService;
use Modules\User\Models\User;

beforeEach(function () {
    Cache::flush();
});

test('product listing is cached under products:list', function () {
    Product::factory()->count(2)->create();

    $catalog = app(ProductCatalogService::class);

    expect(Cache::has(ProductCatalogService::LIST_CACHE_KEY))->toBeFalse();

    $first = $catalog->list();

    expect(Cache::has(ProductCatalogService::LIST_CACHE_KEY))->toBeTrue()
        ->and($first)->toHaveCount(2);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $second = $catalog->list();

    $productQueries = collect(DB::getQueryLog())
        ->filter(fn (array $query): bool => str_contains($query['query'], 'products'));

    expect($second)->toHaveCount(2)
        ->and($productQueries)->toBeEmpty();
});

test('creating a product clears the products:list cache', function () {
    app(ProductCatalogService::class)->list();

    expect(Cache::has(ProductCatalogService::LIST_CACHE_KEY))->toBeTrue();

    Product::factory()->create(['name' => 'Fresh Apple ID']);

    expect(Cache::has(ProductCatalogService::LIST_CACHE_KEY))->toBeFalse();
});

test('updating a product clears the products:list cache', function () {
    $product = Product::factory()->create(['name' => 'Old Name']);

    app(ProductCatalogService::class)->list();

    expect(Cache::has(ProductCatalogService::LIST_CACHE_KEY))->toBeTrue();

    $product->update(['name' => 'New Name']);

    expect(Cache::has(ProductCatalogService::LIST_CACHE_KEY))->toBeFalse();
});

test('stock changes clear the products:list cache', function () {
    $product = Product::factory()->withStock(5)->create();

    app(ProductCatalogService::class)->list();

    expect(Cache::has(ProductCatalogService::LIST_CACHE_KEY))->toBeTrue();

    $product->decrementStock();

    expect(Cache::has(ProductCatalogService::LIST_CACHE_KEY))->toBeFalse();
});

test('checkout stock decrement clears the catalog cache without reading it', function () {
    $user = User::factory()->create();
    $product = Product::factory()->withStock(2)->create();

    app(ProductCatalogService::class)->list();

    expect(Cache::has(ProductCatalogService::LIST_CACHE_KEY))->toBeTrue();

    app(CheckoutService::class)->checkout($user, $product->id, 'cache-checkout-key');

    expect(Cache::has(ProductCatalogService::LIST_CACHE_KEY))->toBeFalse()
        ->and($product->fresh()->stock)->toBe(1);
});

test('guests can fetch the cached product catalog from the api', function () {
    Product::factory()->create([
        'name' => 'Apple ID Silver',
        'price' => '29.99',
        'stock' => 4,
    ]);

    $this->getJson(route('api.products.index'))
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Apple ID Silver')
        ->assertJsonPath('data.0.price', '29.99')
        ->assertJsonPath('data.0.stock', 4);

    expect(Cache::has(ProductCatalogService::LIST_CACHE_KEY))->toBeTrue();

    $this->getJson(route('api.products.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

test('checkout ignores a poisoned products:list cache for inventory decisions', function () {
    $user = User::factory()->create();
    $product = Product::factory()->outOfStock()->create();

    // If checkout ever read this key for availability, it would wrongly allow purchase.
    Cache::put(ProductCatalogService::LIST_CACHE_KEY, collect([
        Product::factory()->make([
            'id' => $product->id,
            'name' => $product->name,
            'price' => $product->price,
            'stock' => 999,
        ]),
    ]), 3600);

    expect(fn () => app(CheckoutService::class)->checkout($user, $product->id, 'poison-cache-key'))
        ->toThrow(InsufficientStockException::class)
        ->and($product->fresh()->stock)->toBe(0);
});
