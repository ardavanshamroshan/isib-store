<?php

use App\Support\JalaliClock;
use Illuminate\Support\Carbon;
use Modules\User\Models\User;

test('the clock renders gregorian moments on the jalali calendar', function () {
    $formatted = JalaliClock::format(Carbon::parse('2026-08-15 20:45:00', 'UTC'));

    expect($formatted)
        ->toContain('مرداد')
        ->toContain('۱۴۰۵');
});

test('the header clock replaces the beta badge and ticks in real time', function () {
    $admin = User::factory()->admin()->create();

    $content = $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-test="jalali-clock"', escape: false)
        ->assertSee('setInterval(() => tick(), 1000)', escape: false)
        ->getContent();

    expect(substr_count($content, 'data-test="jalali-clock"'))->toBe(1)
        ->and($content)->not->toContain('نسخه بتا');
});

test('the dashboard no longer advertises the protected area card', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('ناحیه محافظت‌شده')
        ->assertSee('data-flux-icon', escape: false);
});

test('the panel heading keeps only the fingerprint mark', function () {
    $admin = User::factory()->admin()->create();

    $content = $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->getContent();

    $heading = str($content)->before('پنل فروش اپل آیدی')->after('data-flux-main')->value();

    expect($heading)->not->toContain('/img/apple-logo.svg');
});
