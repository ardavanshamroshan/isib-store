<?php

use Laravel\Sanctum\Sanctum;
use Modules\Order\Models\Order;
use Modules\User\Models\User;

test('valid credentials return a bearer token', function () {
    $user = User::factory()->create([
        'email' => 'api@example.com',
        'password' => 'secret-password',
    ]);

    $response = $this->postJson('/api/v1/auth/token', [
        'email' => 'api@example.com',
        'password' => 'secret-password',
    ], [
        'User-Agent' => 'iSib iOS/1.0 (iPhone 15)',
    ]);

    $response->assertCreated()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonStructure(['token', 'token_type']);

    expect($user->fresh()->tokens()->count())->toBe(1)
        ->and($user->fresh()->tokens()->first()->name)->toBe('iSib iOS/1.0 (iPhone 15)');
});

test('invalid credentials do not issue a token', function () {
    User::factory()->create([
        'email' => 'api@example.com',
        'password' => 'secret-password',
    ]);

    $this->postJson('/api/v1/auth/token', [
        'email' => 'api@example.com',
        'password' => 'wrong-password',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

test('token endpoint validates required fields', function () {
    $this->postJson('/api/v1/auth/token', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password'])
        ->assertJsonMissingValidationErrors(['device_name']);
});

test('token endpoint uses a fallback when user agent is missing', function () {
    $user = User::factory()->create([
        'email' => 'api@example.com',
        'password' => 'secret-password',
    ]);

    $this->withServerVariables(['HTTP_USER_AGENT' => ''])
        ->postJson('/api/v1/auth/token', [
            'email' => 'api@example.com',
            'password' => 'secret-password',
        ])
        ->assertCreated();

    expect($user->fresh()->tokens()->first()->name)->toBe('Unknown device');
});

test('a bearer token authenticates protected API endpoints', function () {
    $customer = User::factory()->create();
    $order = Order::factory()->for($customer)->create();

    Sanctum::actingAs($customer);

    $this->getJson(route('api.orders.show', $order))
        ->assertOk()
        ->assertJsonPath('data.id', $order->id);
});

test('current user endpoint returns the token owner', function () {
    $user = User::factory()->create();

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/auth/user')
        ->assertOk()
        ->assertJsonPath('email', $user->email)
        ->assertJsonPath('is_admin', false);
});

test('protected endpoints reject requests without a token', function () {
    $this->getJson('/api/v1/auth/user')->assertUnauthorized();
});

test('logout revokes the current access token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('web')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/auth/logout')
        ->assertNoContent();

    expect($user->fresh()->tokens()->count())->toBe(0);
});
