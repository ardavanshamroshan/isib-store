<?php

use Livewire\Livewire;
use Modules\Delivery\Models\DeliveryAttempt;
use Modules\Order\Enums\OrderPaymentStatus;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Modules\Payment\Models\Payment;
use Modules\Product\Models\Product;
use Modules\User\Models\User;

test('guests are redirected from admin pages', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('admin.products'))->assertRedirect(route('login'));
    $this->get(route('admin.orders'))->assertRedirect(route('login'));
    $this->get(route('admin.payments'))->assertRedirect(route('login'));
    $this->get(route('admin.deliveries'))->assertRedirect(route('login'));
});

test('the old admin URL no longer exists', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/admin')
        ->assertNotFound();
});

test('non-admin users cannot access the admin panel', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertForbidden();
});

test('admins can visit admin panel pages', function () {
    $admin = User::factory()->admin()->create();

    Product::factory()->create(['name' => 'Apple ID Gold', 'stock' => 2]);
    $order = Order::factory()->create();
    Payment::factory()->for($order)->succeeded()->create();
    DeliveryAttempt::factory()->for($order)->create(['attempt_number' => 1]);

    $this->actingAs($admin);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('پنل مدیریت')
        ->assertSee('کل سفارش‌ها')
        ->assertSee('سفارش‌های در انتظار')
        ->assertSee('تحویل‌های ناموفق');

    $this->get(route('admin.products'))
        ->assertOk()
        ->assertSee('Apple ID Gold');

    $this->get(route('admin.orders'))
        ->assertOk()
        ->assertSee((string) $order->id);

    $this->get(route('admin.payments'))
        ->assertOk()
        ->assertSee('پرداخت‌ها');

    $this->get(route('admin.deliveries'))
        ->assertOk()
        ->assertSee('تلاش‌های تحویل')
        ->assertSee((string) $order->id);
});

test('the panel renders right to left with persian branding', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('dir="rtl"', escape: false)
        ->assertSee('lang="fa"', escape: false)
        ->assertSee('آی‌سیب')
        ->assertSee(config('isib.code'))
        ->assertSee('/img/isib-logo-512.png')
        ->assertSee('/fav/android-chrome-192x192.png');
});

test('the panel footer credits the hiring task and its author on one line', function () {
    $admin = User::factory()->admin()->create();

    $content = $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('این پروژه برای تسک استخدامی')
        ->assertSee('سیب ایرانی')
        ->assertSee('ساخته شده است.')
        ->assertSee('https://sibirani.com/', escape: false)
        ->assertSee('data-test="sib-irani-link"', escape: false)
        ->assertSee('اردوان شام روشن')
        ->assertSee('shamroshanardavan@gmail.com')
        ->assertSee('mailto:shamroshanardavan@gmail.com', escape: false)
        ->getContent();

    $footer = str($content)->after('data-test="admin-footer-message"')->before('</footer>')->value();

    expect($footer)
        ->not->toContain('نسخه بتا')
        ->not->toContain('توسعه‌دهنده');
});

test('the version rides along with the github nav item', function () {
    $admin = User::factory()->admin()->create();

    $nav = str($this->actingAs($admin)->get(route('dashboard'))->getContent())
        ->after('data-test="developer-nav"')
        ->before('</nav>')
        ->value();

    expect($nav)
        ->toContain('v'.config('isib.version'))
        ->not->toContain('BETA');
});

test('apple artwork is used to identify the panel purpose', function () {
    $admin = User::factory()->admin()->create();

    Product::factory()->create();

    $this->actingAs($admin);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('/img/apple-logo.svg');
});

test('panel sections use lucide icons instead of apple artwork', function () {
    $admin = User::factory()->admin()->create();

    Product::factory()->create();

    $this->actingAs($admin);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('/img/touch-id.svg');

    $this->get(route('admin.products'))
        ->assertOk()
        ->assertSee('data-flux-icon', escape: false);
});

test('the sidebar groups store orders and fulfillment separately', function () {
    $admin = User::factory()->admin()->create();

    $content = $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('فروشگاه و سفارشات')
        ->assertSee('پرداخت و تحویل')
        ->assertSee('تلاش‌های تحویل')
        ->assertSee(route('admin.deliveries'))
        ->getContent();

    expect(strpos($content, 'فروشگاه و سفارشات'))
        ->toBeLessThan(strpos($content, __('Products')))
        ->and(strpos($content, 'پرداخت و تحویل'))
        ->toBeLessThan(strpos($content, __('Delivery attempts')));
});

test('admin delivery policy allows administrators to view any attempt', function () {
    $admin = User::factory()->admin()->create();
    $attempt = DeliveryAttempt::factory()->create();

    expect($admin->can('viewAny', DeliveryAttempt::class))->toBeTrue()
        ->and($admin->can('view', $attempt))->toBeTrue();
});

test('admin order policy allows administrators to view any order', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->create();

    expect($admin->can('viewAny', Order::class))->toBeTrue()
        ->and($admin->can('view', $order))->toBeTrue();
});

test('customers cannot list orders in admin but can view their own', function () {
    $customer = User::factory()->create();
    $ownOrder = Order::factory()->for($customer)->create();
    $otherOrder = Order::factory()->create();

    expect($customer->can('viewAny', Order::class))->toBeFalse()
        ->and($customer->can('view', $ownOrder))->toBeTrue()
        ->and($customer->can('view', $otherOrder))->toBeFalse();
});

test('admins update product inventory from the panel', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['stock' => 3]);

    Livewire::actingAs($admin)
        ->test('pages::admin.products')
        ->call('editStock', $product->id)
        ->assertSet('stock', 3)
        ->set('stock', 25)
        ->call('saveStock')
        ->assertHasNoErrors()
        ->assertSet('showStockDialog', false);

    expect($product->fresh()->stock)->toBe(25);
});

test('inventory update rejects negative stock', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['stock' => 3]);

    Livewire::actingAs($admin)
        ->test('pages::admin.products')
        ->call('editStock', $product->id)
        ->set('stock', -5)
        ->call('saveStock')
        ->assertHasErrors('stock');

    expect($product->fresh()->stock)->toBe(3);
});

test('admins cancel an order from the panel', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->create();

    Livewire::actingAs($admin)
        ->test('pages::admin.orders')
        ->call('viewOrder', $order->id)
        ->call('cancelOrder');

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled);
});

test('admins refund a paid order from the panel', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->paid()->create();

    Livewire::actingAs($admin)
        ->test('pages::admin.orders')
        ->call('viewOrder', $order->id)
        ->call('refundOrder');

    expect($order->fresh()->payment_status)->toBe(OrderPaymentStatus::Refunded);
});
