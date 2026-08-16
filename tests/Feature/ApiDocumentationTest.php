<?php

test('api documentation ui is available', function () {
    $this->get('/docs/api')
        ->assertOk();
});

test('openapi document lists the versioned store endpoints only', function () {
    $document = $this->getJson('/docs/api.json')
        ->assertOk()
        ->json();

    expect($document['openapi'])->toStartWith('3.')
        ->and($document['info']['title'])->toContain('iSib')
        ->and($document['servers'][0]['url'])->toEndWith('/api/v1')
        ->and($document['paths'])->toHaveKeys([
            '/products',
            '/auth/token',
            '/auth/user',
            '/auth/logout',
            '/orders',
            '/orders/checkout',
            '/orders/{order}',
            '/orders/{order}/cancel',
            '/orders/{order}/refund',
            '/webhooks/payment',
        ]);

    // Sanctum bearer auth must be advertised as the API security scheme.
    $bearerSchemes = collect($document['components']['securitySchemes'] ?? [])
        ->filter(fn (array $scheme): bool => ($scheme['type'] ?? null) === 'http'
            && ($scheme['scheme'] ?? null) === 'bearer');

    expect($bearerSchemes)->not->toBeEmpty();

    // Web UI routes must never leak into the API contract.
    expect($document['paths'])->not->toHaveKey('/login')
        ->and(collect($document['paths'])->keys()->filter(
            fn (string $path): bool => str_starts_with($path, '/admin'),
        ))->toBeEmpty();

    $checkout = $document['paths']['/orders/checkout']['post'];
    $checkoutHeaders = collect($checkout['parameters'] ?? [])
        ->where('in', 'header')
        ->pluck('name');

    expect($checkoutHeaders)->toContain('Idempotency-Key')
        ->and($checkout['responses'])->toHaveKeys(['201', '401', '422', '429']);

    $webhookHeaders = collect($document['paths']['/webhooks/payment']['post']['parameters'] ?? [])
        ->where('in', 'header')
        ->pluck('name');

    expect($webhookHeaders)->toContain('X-Signature');
});
