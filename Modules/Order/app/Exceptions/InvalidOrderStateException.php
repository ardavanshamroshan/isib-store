<?php

namespace Modules\Order\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Order\Models\Order;

class InvalidOrderStateException extends Exception
{
    public static function cannotCancel(Order $order): self
    {
        return new self(
            "Order [{$order->id}] cannot be cancelled after delivery."
        );
    }

    public static function cannotRefund(Order $order): self
    {
        return new self(
            "Order [{$order->id}] can only be refunded after a successful payment."
        );
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 422);
    }
}
