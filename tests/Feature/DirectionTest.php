<?php

use App\Support\Direction;

test('persian and other rtl locales resolve to rtl', function (string $locale) {
    expect(Direction::for($locale))->toBe('rtl');
})->with(['fa', 'fa_IR', 'ar', 'he', 'ur']);

test('latin locales resolve to ltr', function (string $locale) {
    expect(Direction::for($locale))->toBe('ltr');
})->with(['en', 'en_US', 'de', 'fr']);

test('the active persian locale drives the document direction', function () {
    expect(Direction::current())->toBe('rtl')
        ->and(Direction::isRtl())->toBeTrue();
});
