<?php

namespace Modules\Order\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Order\Models\Order;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'product_id' => $this->product_id,
            'amount' => $this->amount,
            'status' => $this->status->value,
            'payment_status' => $this->payment_status->value,
            'delivery_status' => $this->delivery_status->value,
            'idempotency_key' => $this->idempotency_key,
        ];
    }
}
