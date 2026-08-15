<?php

namespace Modules\Order\Exceptions;

use Exception;
use Modules\Product\Models\Product;

class InsufficientStockException extends Exception
{
    public static function forProduct(Product $product): self
    {
        return new self("Product [{$product->id}] is out of stock.");
    }
}
