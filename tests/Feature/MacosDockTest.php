<?php

use App\Support\DockIcons;
use Modules\User\Models\User;

test('dock icons are discovered from the public folder', function () {
    $icons = DockIcons::all();

    expect($icons)->not->toBeEmpty()
        ->and($icons->pluck('path'))->toContain('/img/dock/safari.png')
        ->and($icons->pluck('path'))->toContain('/img/dock/xcode.png')
        ->and($icons->every(fn (array $icon): bool => file_exists(public_path(ltrim($icon['path'], '/')))))->toBeTrue();
});

test('the footer renders the dock ribbon with duplicated icons for a seamless loop', function () {
    $admin = User::factory()->admin()->create();

    $content = $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('dock-marquee', escape: false)
        ->getContent();

    expect(substr_count($content, '/img/dock/safari.png'))->toBe(2);
});

test('the dock sits behind the frosted footer message', function () {
    $admin = User::factory()->admin()->create();

    $content = $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-test="admin-footer-dock"', escape: false)
        ->assertSee('data-test="admin-footer-message"', escape: false)
        ->assertSee('backdrop-blur-md', escape: false)
        ->getContent();

    expect(strpos($content, 'data-test="admin-footer-dock"'))
        ->toBeLessThan(strpos($content, 'data-test="admin-footer-message"'));
});

test('the dock only rides along with the dashboard footer', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.orders'))
        ->assertOk()
        ->assertSee('data-test="admin-footer"', escape: false)
        ->assertDontSee('dock-marquee', escape: false);
});
