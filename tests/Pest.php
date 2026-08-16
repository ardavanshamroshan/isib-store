<?php

use App\Services\Admin\BusinessLogService;
use App\Support\BusinessEventLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Point the business log channel at a throwaway file and start from empty.
 */
function freshBusinessLog(): string
{
    $path = storage_path('logs/testing-business.log');

    config(['logging.channels.'.BusinessEventLogger::CHANNEL.'.path' => $path]);
    Log::forgetChannel(BusinessEventLogger::CHANNEL);

    if (is_file($path)) {
        unlink($path);
    }

    return $path;
}

/**
 * @return list<array{level: string, event: string, logged_at: ?string, context: array<string, mixed>, body: string}>
 */
function businessLogEntries(): array
{
    return app(BusinessLogService::class)->entries();
}

function businessLogContents(): string
{
    $path = app(BusinessLogService::class)->path();

    return is_file($path) ? (string) file_get_contents($path) : '';
}
