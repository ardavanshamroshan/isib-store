<?php

namespace Modules\Product\Http\Controllers;

use App\Http\Controllers\Controller;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Product\Http\Resources\ProductResource;
use Modules\Product\Services\ProductCatalogService;

#[Group('Catalog', weight: 1)]
class ProductController extends Controller
{
    public function __construct(
        private ProductCatalogService $catalog,
    ) {}

    /**
     * Public product catalog (Redis-cached `products:list`).
     *
     * Stock in the response is display-only — checkout re-reads inventory under a row lock.
     */
    #[Endpoint(title: 'List products')]
    public function index(): AnonymousResourceCollection
    {
        return ProductResource::collection($this->catalog->list());
    }
}
