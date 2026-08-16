<?php

use App\Services\Admin\BusinessLogService;
use App\Support\BusinessEventLogger;
use Livewire\Livewire;
use Modules\User\Models\User;

beforeEach(fn () => freshBusinessLog());

afterEach(function () {
    $path = storage_path('logs/testing-business.log');

    if (is_file($path)) {
        unlink($path);
    }
});

test('guests and customers cannot reach the business log page', function () {
    $this->get(route('admin.logs'))->assertRedirect(route('login'));

    $customer = User::factory()->create();

    $this->actingAs($customer)
        ->get(route('admin.logs'))
        ->assertForbidden();

    expect($customer->can('view-business-logs'))->toBeFalse()
        ->and(User::factory()->admin()->create()->can('view-business-logs'))->toBeTrue();
});

test('admins see formatted business events with preserved whitespace', function () {
    $admin = User::factory()->admin()->create();

    app(BusinessEventLogger::class)->log('order.created', [
        'order_id' => 41,
        'user_id' => 7,
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.logs'))
        ->assertOk()
        ->assertSee('گزارش رویدادها')
        ->assertSee('order.created')
        ->assertSee('data-test="log-terminal"', escape: false)
        ->assertSee('terminal-body')
        ->assertSee('tail -n 200 testing-business.log')
        ->assertSee('terminal-event-blue')
        ->assertSee('json-view')
        ->assertSee('json-key')
        ->assertSee('dir="ltr"', escape: false)
        ->assertSee('<span class="json-key">"order_id"</span>: <span class="json-number">41</span>', escape: false);
});

test('the business log page is linked from the developer nav', function () {
    $admin = User::factory()->admin()->create();

    $nav = str($this->actingAs($admin)->get(route('dashboard'))->getContent())
        ->after('data-test="developer-nav"')
        ->before('</nav>')
        ->value();

    expect($nav)->toContain(route('admin.logs'))
        ->toContain(__('Business logs'));
});

test('admins can download the business log file', function () {
    $admin = User::factory()->admin()->create();

    app(BusinessEventLogger::class)->log('payment.received', ['order_id' => 3]);

    Livewire::actingAs($admin)
        ->test('pages::admin.logs')
        ->call('download')
        ->assertFileDownloaded();
});

test('downloading an empty log warns instead of failing', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test('pages::admin.logs')
        ->call('download')
        ->assertNoFileDownloaded();
});

test('admins can clear the business log', function () {
    $admin = User::factory()->admin()->create();

    app(BusinessEventLogger::class)->log('delivery.failed', ['order_id' => 9]);

    expect(businessLogEntries())->toHaveCount(1);

    Livewire::actingAs($admin)
        ->test('pages::admin.logs')
        ->call('clear');

    expect(businessLogEntries())->toBeEmpty()
        ->and(businessLogContents())->toBe('')
        ->and(app(BusinessLogService::class)->exists())->toBeTrue();
});

test('unparsable lines are still shown instead of breaking the page', function () {
    $admin = User::factory()->admin()->create();

    file_put_contents(app(BusinessLogService::class)->path(), "not json at all\n");

    $this->actingAs($admin)
        ->get(route('admin.logs'))
        ->assertOk()
        ->assertSee('not json at all')
        ->assertSee('unparsable');
});
