<?php

use Modules\User\Models\User;

test('settings pages render inside the panel layout', function (string $route) {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route($route))
        ->assertOk()
        ->assertSee('data-flux-sidebar', escape: false)
        ->assertSee(route('admin.orders'))
        ->assertSee(config('isib.code'));
})->with(['profile.edit', 'security.edit', 'appearance.edit']);

test('non-admin users see no admin links in the sidebar', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertDontSee(route('admin.orders'))
        ->assertDontSee(route('admin.payments'));
});

test('the sidebar nav only lists panel sections', function () {
    $admin = User::factory()->admin()->create();

    $sidebar = str($this->actingAs($admin)->get(route('dashboard'))->getContent())
        ->after('data-flux-sidebar-nav')
        ->before('</nav>')
        ->value();

    expect($sidebar)
        ->toContain(__('Orders'))
        ->not->toContain(__('Profile'))
        ->not->toContain(__('Security'))
        ->not->toContain(__('Appearance'));
});

test('the footer renders in the layout footer area', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-flux-footer', escape: false)
        ->assertSee('این پروژه برای تسک استخدامی')
        ->assertSee('سیب ایرانی')
        ->assertSee('https://sibirani.com/', escape: false);
});

test('the sidebar brand shows the name and code on a single tinted line', function () {
    $admin = User::factory()->admin()->create();

    $brand = str($this->actingAs($admin)->get(route('dashboard'))->getContent())
        ->after('data-flux-sidebar-header')
        ->before('</a>')
        ->value();

    expect($brand)
        ->toContain(config('isib.name'))
        ->toContain(config('isib.code'))
        ->toContain('bg-brand-100/70')
        ->and(substr_count($brand, config('isib.name')))->toBe(1);
});

test('the sidebar footer links to developer references', function () {
    $admin = User::factory()->admin()->create();

    $content = $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee(__('Developers'))
        ->assertSee(__('API documentation'))
        ->assertSee(__('Guide'))
        ->assertSee(__('GitHub repository'))
        ->assertSee(config('isib.links.github'))
        ->getContent();

    expect(substr_count($content, 'target="_blank"'))->toBe(3)
        ->and(strpos($content, 'data-test="developer-nav"'))
        ->toBeGreaterThan(strpos($content, __('Payments')))
        ->and(strpos($content, 'data-test="developer-nav"'))
        ->toBeLessThan(strpos($content, 'data-test="sidebar-menu-button"'));
});

test('the profile dropdown exposes an appearance switcher', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-test="appearance-switcher"', escape: false)
        ->assertSee('x-model="$flux.appearance"', escape: false)
        ->assertSee(__('Light'))
        ->assertSee(__('Dark'))
        ->assertSee(__('System'));
});

test('the panel sidebar no longer advertises touch id', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('نشست امن مدیریت');
});

test('the login page offers clickable demo credentials below the form', function () {
    $content = $this->get(route('login'))
        ->assertOk()
        ->assertSee('ورود')
        ->assertSee('admin@example.com')
        ->assertSee('data-test="fill-demo-credentials"', escape: false)
        ->assertSee('data-test="copy-demo-credentials"', escape: false)
        ->assertSee('id="email"', escape: false)
        ->assertSee('id="password"', escape: false)
        ->getContent();

    expect(mb_strpos($content, 'fill-demo-credentials'))
        ->toBeGreaterThan(mb_strpos($content, '</form>'));
});

test('auth pages are translated', function () {
    $user = User::factory()->create();

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('نشانی ایمیل')
        ->assertSee('گذرواژه');

    $this->actingAs($user)
        ->get(route('password.confirm'))
        ->assertOk()
        ->assertSee('تأیید')
        ->assertSee('این بخش امن برنامه است. لطفاً پیش از ادامه گذرواژه خود را تأیید کنید.');
});
