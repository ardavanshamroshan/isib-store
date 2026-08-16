<?php

namespace Modules\Order\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * Human label for panels and notifications. Translations live in lang/*.json
     * so the enum stays the single source of truth for wording.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Completed => __('Completed'),
            self::Cancelled => __('Cancelled'),
        };
    }

    /**
     * Flux badge color for this state.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Completed => 'green',
            self::Cancelled => 'red',
        };
    }
}
