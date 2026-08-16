<?php

namespace Modules\Order\Enums;

enum OrderDeliveryStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Delivered = 'delivered';
    case Failed = 'failed';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => __('Not started'),
            self::Processing => __('Processing'),
            self::Delivered => __('Delivered'),
            self::Failed => __('Delivery failed'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'zinc',
            self::Processing => 'blue',
            self::Delivered => 'green',
            self::Failed => 'red',
        };
    }
}
