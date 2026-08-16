<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use IntlDateFormatter;

class JalaliClock
{
    /**
     * Format a moment as a Jalali (Persian calendar) date and time.
     */
    public static function format(?Carbon $moment = null): string
    {
        $moment = ($moment ?? Carbon::now())->setTimezone(self::timezone());

        if (! class_exists(IntlDateFormatter::class)) {
            return $moment->format('Y/m/d H:i');
        }

        $formatter = new IntlDateFormatter(
            'fa_IR@calendar=persian',
            IntlDateFormatter::FULL,
            IntlDateFormatter::NONE,
            self::timezone(),
            IntlDateFormatter::TRADITIONAL,
            'd MMMM y − HH:mm:ss'
        );

        return $formatter->format($moment) ?: $moment->format('Y/m/d H:i');
    }

    public static function timezone(): string
    {
        return config('isib.timezone') ?? config('app.timezone', 'UTC');
    }
}
