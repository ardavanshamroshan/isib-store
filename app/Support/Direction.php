<?php

namespace App\Support;

class Direction
{
    /**
     * Resolve the document direction for the active locale.
     */
    public static function current(): string
    {
        return static::for(app()->getLocale());
    }

    public static function for(string $locale): string
    {
        $language = str($locale)->before('_')->before('-')->lower()->value();

        return in_array($language, (array) config('isib.rtl_locales', []), true)
            ? 'rtl'
            : 'ltr';
    }

    public static function isRtl(): bool
    {
        return static::current() === 'rtl';
    }
}
