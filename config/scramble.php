<?php

use Dedoc\Scramble\Http\Middleware\RestrictedDocsAccess;
use Dedoc\Scramble\SecurityDocumentation\MiddlewareAuthSecurityStrategy;
use Dedoc\Scramble\Support\Generator\SecurityScheme;

return [

    /*
     * Only versioned API routes are documented. Web UI routes (Fortify login,
     * Livewire /dashboard, /settings) are intentionally out of the OpenAPI doc.
     */
    'api_path' => 'api/v1',

    'api_domain' => null,

    'export_path' => 'api.json',

    'cache' => [
        'key' => 'scramble.openapi',
        'store' => 'file',
    ],

    'info' => [
        'version' => env('API_VERSION', env('ISIB_VERSION', '0.1.0-beta')),

        /*
         * Overview for /docs/api — keep route details in controllers/FormRequests
         * so Scramble can infer them; this block is human context only.
         */
        'description' => <<<'MD'
# iSib store API — v1

Versioned JSON API (`/api/v1`) for catalog browsing, checkout, orders, and payment webhooks.

## Authentication

- Token flow (Laravel Sanctum): `POST /api/v1/auth/token` with `email`, `password`, `device_name` returns a bearer token. Send it as `Authorization: Bearer <token>` on authenticated endpoints. Revoke with `POST /api/v1/auth/logout`.
- Guests may call `GET /api/v1/products` and `POST /api/v1/webhooks/payment` (webhook requires `X-Signature`).
- The web app + admin panel log in via session (Fortify) at `/login` and `/dashboard/*` — browser-only, not part of this API.

## Important headers

| Header | Used by | Purpose |
| --- | --- | --- |
| `Idempotency-Key` | `POST /api/v1/orders/checkout` | Safe client retries |
| `X-Signature` | `POST /api/v1/webhooks/payment` | HMAC-SHA256 of the raw body |

## Error shape

JSON APIs return `{"message":"..."}` (and validation `errors` on `422`). Notable statuses: `401` (auth/HMAC), `403` (policy), `409` (idempotency conflict), `422` (validation / insufficient stock), `429` (rate limit).
MD,
    ],

    'ui' => [
        'title' => env('ISIB_NAME_LATIN', 'iSib').' API',
    ],

    'renderer' => 'elements',

    'renderers' => [
        'elements' => [
            'view' => 'scramble::docs',
            'theme' => 'light',
            'hideTryIt' => false,
            'hideSchemas' => false,
            'logo' => '',
            'tryItCredentialsPolicy' => 'include',
            'layout' => 'responsive',
            'router' => 'hash',
        ],
        'scalar' => [
            'view' => 'scramble::scalar',
            'cdn' => 'https://cdn.jsdelivr.net/npm/@scalar/api-reference',
            'theme' => 'laravel',
            'proxyUrl' => 'https://proxy.scalar.com',
            'darkMode' => false,
            'showDeveloperTools' => 'never',
            'agent' => ['disabled' => true],
            'credentials' => 'include',
        ],
    ],

    'servers' => null,

    'enum_cases_description_strategy' => 'description',

    'enum_cases_names_strategy' => false,

    'flatten_deep_query_parameters' => true,

    'middleware' => [
        'web',
        RestrictedDocsAccess::class,
    ],

    'extensions' => [],

    /*
     * Bearer-token auth for documented `auth:sanctum` routes. The public
     * catalog and payment webhook stay security: [] via the strategy.
     */
    'security_strategy' => [
        MiddlewareAuthSecurityStrategy::class,
        [
            'middleware' => ['auth:sanctum'],
            'scheme' => SecurityScheme::http('bearer'),
        ],
    ],
];
