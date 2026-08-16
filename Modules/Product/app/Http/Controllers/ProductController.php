<?php

namespace Modules\Product\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Product\Http\Resources\ProductResource;
use Modules\Product\Services\ProductCatalogService;

class ProductController extends Controller
{
    public function __construct(
        private ProductCatalogService $catalog,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return ProductResource::collection($this->catalog->list());
    }
}
