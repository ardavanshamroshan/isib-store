<?php

namespace Modules\Delivery\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Delivery\Database\Factories\DeliveryAttemptFactory;
use Modules\Delivery\Enums\DeliveryAttemptStatus;
use Modules\Delivery\Policies\DeliveryAttemptPolicy;
use Modules\Order\Models\Order;

#[Fillable([
    'order_id',
    'attempt_number',
    'status',
    'error_message',
])]
#[UsePolicy(DeliveryAttemptPolicy::class)]
class DeliveryAttempt extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'status' => DeliveryAttemptStatus::class,
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    protected static function newFactory(): DeliveryAttemptFactory
    {
        return DeliveryAttemptFactory::new();
    }
}
