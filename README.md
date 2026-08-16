# iSib

Digital storefront for Apple IDs and application subscriptions.

**English** · [فارسی](README.fa.md)

Laravel modular monolith: inventory-safe checkout, HMAC payment webhooks, async delivery with retries, policy-based authorization, Redis cache/queue, Sanctum API, Livewire admin panel.

| Layer | Choice |
| --- | --- |
| Runtime | PHP 8.3+ (local: 8.4) |
| Framework | Laravel 13 |
| Auth | Fortify (web session) + Sanctum (API bearer) |
| UI | Livewire 4 + Flux |
| Database | MySQL 8+ (PostgreSQL via Eloquent/migrations) |
| Queue / cache | Redis |
| Modules | `nwidart/laravel-modules` |
| Tests / style | PestPHP / Pint |

## Contents

- [Summary](#summary)
- [Installation](#installation)
- [Environment setup](#environment-setup)
- [Architecture](#architecture)
  - [System diagram](#system-diagram)
  - [Module responsibilities](#module-responsibilities)
  - [Request flows](#request-flows)
- [Module structure](#module-structure)
- [Database](#database)
- [Checkout flow](#checkout-flow)
- [Concurrency strategy](#concurrency-strategy)
- [Idempotency design](#idempotency-design)
- [Payment webhook security](#payment-webhook-security)
- [Queue architecture](#queue-architecture)
- [Security](#security)
  - [HMAC validation](#hmac-validation)
  - [Authorization](#authorization)
  - [Sensitive data protection](#sensitive-data-protection)
- [Scaling (100k orders/day)](#scaling-100k-ordersday)
  - [Bottlenecks](#bottlenecks)
  - [Database](#database-1)
  - [Queue workers](#queue-workers)
  - [Caching](#caching)
  - [App tier](#app-tier)
- [Decisions](#decisions)
- [Demo Accounts](#demo-accounts)
- [Database Seeding](#database-seeding)
- [Testing](#testing)
- [Assignment Coverage](#assignment-coverage)
- [API surface (quick ref)](#api-surface-quick-ref)

---

## Summary

A plain-language tour of what this project is and where to read the details.

iSib is a small but production-shaped store that sells Apple IDs and app subscriptions. A customer places an order, pays, and the account is delivered automatically in the background. The interesting engineering is in the promises the system keeps around money and stock: it never sells more than it has, never charges or delivers the same order twice, and never trusts a payment callback it cannot prove is genuine.

**Where to start reading**

- New here? Begin with [Installation](#installation) and [Environment setup](#environment-setup).
- Want the big picture? Read [Architecture](#architecture) and [Module structure](#module-structure).
- Care about correctness? The core is [Checkout flow](#checkout-flow), [Concurrency strategy](#concurrency-strategy) and [Idempotency design](#idempotency-design).
- Care about money safety? Read [Payment webhook security](#payment-webhook-security) and [Security](#security).
- Care about delivery? See [Queue architecture](#queue-architecture).
- Thinking about growth? Read [Scaling (100k orders/day)](#scaling-100k-ordersday) and [Decisions](#decisions).

**What the assignment asked for, and where it lives**

_Architecture — a modular monolith with clear responsibilities and no unnecessary abstractions._

- [x] Modular monolith → [Architecture](#architecture)
- [x] Clear responsibilities → [Module structure](#module-structure)
- [x] No unnecessary abstractions → [Decisions](#decisions)

_Database — the right indexes, real constraints, and safe transactions._

- [x] Proper indexes → [Database](#database)
- [x] Constraints → [Database](#database)
- [x] Transaction handling → [Concurrency strategy](#concurrency-strategy)

_Security — signed webhooks, policy-based access, and protected secrets._

- [x] HMAC → [Payment webhook security](#payment-webhook-security)
- [x] Policies → [Authorization](#authorization)
- [x] Sensitive-data protection → [Sensitive data protection](#sensitive-data-protection)

_Reliability — asynchronous work that retries and never double-processes._

- [x] Queue → [Queue architecture](#queue-architecture)
- [x] Retry → [Queue architecture](#queue-architecture)
- [x] Idempotency → [Idempotency design](#idempotency-design)

_Testing — the business-critical paths are covered by feature tests._

- [x] Checkout, oversell, idempotency, webhook, authorization → [Testing](#testing)

_Documentation — setup, decisions, and the scaling & security answers._

- [x] Setup, architecture decisions, scaling answer, security answer → this document

---

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate

# Edit .env (see Environment setup)

brew services start redis   # or equivalent
redis-cli ping              # PONG

php artisan migrate:fresh --seed
npm install && npm run build

# Local: Herd → https://isib.test  |  or php artisan serve
composer run setup          # shortcut once .env is ready
```

Verify:

```bash
php artisan about           # Cache=redis, Queue=redis
php artisan test
vendor/bin/pint --test
```

---

## Environment setup

Required:

```env
APP_URL=https://isib.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=isib
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=redis
CACHE_STORE=redis
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379

AUTH_MODEL=Modules\User\Models\User
PAYMENT_WEBHOOK_SECRET=<long-random-secret>
```

| Variable | Role |
| --- | --- |
| `AUTH_MODEL` | Eloquent user class (module-owned; do not leave `App\Models\User`) |
| `PAYMENT_WEBHOOK_SECRET` | Shared HMAC secret for `X-Signature` |
| `QUEUE_CONNECTION` / `CACHE_STORE` | Must be `redis` in non-test environments |

Optional: `DB_CONNECTION=pgsql` + port/credentials for PostgreSQL.

Workers (separate process):

```bash
php artisan queue:work redis --tries=3 --backoff=1,5,15
```

---

## Architecture

### System diagram

```text
┌──────────────┐     bearer / session      ┌─────────────────────────────┐
│ Mobile / API │ ─────────────────────────►│  /api/v1  (bootstrap prefix) │
│ Browser admin│ ── session (Fortify) ────►│  Livewire /dashboard/*       │
└──────────────┘                           └──────────────┬──────────────┘
                                                          │
        ┌─────────────────────────────────────────────────┼───────────────────┐
        │ Modular monolith (one deployable)               │                   │
        │  User │ Product │ Order │ Payment │ Delivery    ▼                   │
        │                     CheckoutService ──► CreateOrderAction           │
        │                     PaymentWebhookService ──► DeliverOrderJob       │
        │                     OrderPolicy / ProductPolicy                     │
        └──────────────┬──────────────────┬──────────────────┬────────────────┘
                       ▼                  ▼                  ▼
                   MySQL/PG            Redis              Redis
                   (domain)         (cache)            (queue)
```

### Module responsibilities

| Module | Owns | Does not own |
| --- | --- | --- |
| **User** | Identity, Sanctum tokens, `is_admin` | Checkout / payments |
| **Product** | Catalog, stock, `products:list` cache | Order lifecycle |
| **Order** | Checkout, idempotency, order status, cancel/refund | Gateway crypto, delivery provider |
| **Payment** | Webhook ingest, payment rows, HMAC middleware | Stock mutation |
| **Delivery** | `DeliverOrderJob`, attempts, simulated provider | Payment confirmation |

HTTP API routes live under each module’s `routes/api.php` and are loaded once from root `routes/api.php` so `apiPrefix: api/v1` in `bootstrap/app.php` applies uniformly. Web/admin routes stay in `routes/web.php`.

Business rules live in **Services** (orchestration) and **Actions** (single operations). Livewire pages and controllers stay thin.

### Request flows

**Checkout**

```text
POST /api/v1/orders/checkout  (+ Idempotency-Key, auth:sanctum)
  → throttle:checkout
  → CheckoutController → CheckoutService
      → outer idempotency lookup
      → TX: inner lookup → lockForUpdate(product) → stock check
        → CreateOrderAction → decrementStock
  → OrderResource (201 | 200 | 409 | 422)
```

**Payment webhook**

```text
POST /api/v1/webhooks/payment  (+ X-Signature)
  → throttle:payment-webhook
  → VerifyPaymentWebhookSignature (HMAC over raw body)
  → PaymentWebhookService
      → TX: lockForUpdate(order) → upsert Payment by transaction_id
      → first success: payment=paid + delivery=processing
      → terminal paid/refunded state ignores later failure regressions
      → DeliverOrderJob::dispatch()->afterCommit()
  → PaymentResource (HTTP returns; delivery is async)
```

**Delivery**

```text
queue worker → unique DeliverOrderJob(order_id) (tries=3, backoff 1/5/15s)
  → SimulatedAccountDeliveryService
  → success → status=completed + delivery_status=delivered + attempt row
  → throw → attempt failed → retry
  → exhausted → failed() → delivery_status=failed + failed_jobs
```

---

## Module structure

```text
Modules/<Name>/
├── app/{Http,Models,Services,Actions,Jobs,Policies,Providers,Observers,…}
├── database/{migrations,factories,seeders}
├── routes/{api.php,web.php}
├── resources/
├── config/
└── tests/
```

No repository layer, CQRS, or event sourcing. Boundaries first; extra patterns only when a real need appears.

---

## Database

| Table | Module | Notes |
| --- | --- | --- |
| `users` | User | Auth identity; `is_admin` |
| `products` | Product | `name`, `price decimal(12,2)`, `stock` |
| `orders` | Order | Separate `status` / `payment_status` / `delivery_status`; unique `idempotency_key`; amount snapshot |
| `payments` | Payment | Unique `transaction_id`; JSON `gateway_response` (non-secret fields only) |
| `delivery_attempts` | Delivery | Unique `(order_id, attempt_number)` |
| `personal_access_tokens` | Sanctum | API bearer tokens |
| `failed_jobs` | Framework | Exhausted queue payloads |

**Why three order status columns:** payment can succeed while delivery fails. One enum cannot model that cleanly.

**Order lifecycle:** checkout creates `status=pending`, `payment_status=pending`, `delivery_status=pending`. The first successful callback changes only payment to `paid` and delivery to `processing`. Successful delivery is the point where the overall order becomes `completed`; exhausted retries leave the overall order pending with `delivery_status=failed` for operator recovery.

**Cancellation / refund:** cancellation locks the order and product rows, marks an undelivered order cancelled, and restores its one reserved stock unit exactly once. Delivered orders cannot be cancelled or restocked. A cancelled order is skipped by delivery. Refund is a separate, idempotent transition allowed only from `payment_status=paid`; this assignment records the refund state but does not integrate a real gateway refund API.

**Indexes (gist):** FK + status columns for ops filters; `(user_id, created_at)` for “my orders”; unique keys for idempotency and webhook dedupe.

```bash
php artisan migrate:status
php artisan test --compact --filter=DatabaseSchema
```

---

## Checkout flow

`CheckoutService` orchestrates; `CreateOrderAction` inserts the order.

1. Optional outer idempotent hit → return existing order (no TX).
2. Open transaction.
3. Inner idempotent re-check.
4. `Product::…->lockForUpdate()`.
5. Ensure `stock ≥ 1`.
6. Create pending order (amount = product price snapshot).
7. `decrementStock()` (also clears catalog cache).

Controllers and Livewire do not contain this logic.

```bash
php artisan test --compact --filter=CheckoutService
```

---

## Concurrency strategy

Without locking, two buyers can both read `stock = 1` and oversell.

| | Pessimistic (used) | Optimistic |
| --- | --- | --- |
| Mechanism | `lockForUpdate()` in the checkout TX | Version column; conditional UPDATE |
| On conflict | Second waiter sees updated stock | Zero-row update → retry |
| Fit | Last-unit digital inventory | High-read / rare-write catalogs |

Chosen because oversell is a hard failure. Contended hot SKUs serialize; correctness > peak throughput on that row.

```bash
php artisan test --compact --filter=Oversell
```

---

## Idempotency design

Clients send `Idempotency-Key` on checkout.

| Call | Result |
| --- | --- |
| First | `201`, stock −1 |
| Same key + same body | `200`, same order, stock unchanged |
| Same key + different `product_id` | `409` |
| Same key, other user | Policy `403` |

Defense in depth:

1. Lookup outside TX — cheap replay.
2. Lookup inside TX — closes the race window before lock/decrement.
3. Unique index on `orders.idempotency_key`.
4. Catch `UniqueConstraintViolationException` → return winner’s order.

App-level “if exists return” alone is not enough under concurrency.

```bash
php artisan test --compact --filter=CheckoutIdempotency
```

---

## Payment webhook security

Public endpoint. Body is untrusted until HMAC verifies.

```http
POST /api/v1/webhooks/payment
X-Signature: <hmac_sha256_hex_of_raw_body>
Content-Type: application/json

{"order_id":1,"transaction_id":"txn_123","status":"succeeded"}
```

- Secret: `PAYMENT_WEBHOOK_SECRET` → `config('services.payment_webhook.secret')`.
- Middleware verifies **raw body** bytes (not re-encoded JSON).
- Missing/invalid signature → `401` before Form Request / service.
- Unique `transaction_id` makes gateway retries idempotent.
- The order row is locked while applying callbacks; paid/refunded states cannot regress and delivery dispatches once.
- Signatures and secrets are never logged.

```bash
BODY='{"order_id":1,"transaction_id":"txn_123","status":"succeeded"}'
SIG=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "$PAYMENT_WEBHOOK_SECRET" | awk '{print $2}')
curl -s -X POST "$APP_URL/api/v1/webhooks/payment" \
  -H "Content-Type: application/json" -H "X-Signature: $SIG" -d "$BODY"
```

```bash
php artisan test --compact --filter=PaymentWebhook
```

---

## Queue architecture

Delivery is async so the webhook ACKs the gateway quickly.

| Concern | Choice |
| --- | --- |
| Driver | Redis |
| Job | `Modules\Delivery\Jobs\DeliverOrderJob` |
| Dispatch | `afterCommit()` after first successful payment |
| Deduplication | `ShouldBeUnique`, keyed by `order_id` |
| Tries / backoff | 3 / `[1, 5, 15]` seconds |
| Caps | `$maxExceptions = 3`, `$timeout = 60` (&lt; Redis `retry_after` 90) |
| Exhausted | `failed()` → `orders.delivery_status = failed` + `failed_jobs` |
| Horizon | Not used — `queue:work` + `queue:failed` |

```bash
php artisan queue:work redis --tries=3 --backoff=1,5,15
php artisan queue:failed
php artisan queue:retry all
php artisan test --compact --filter=DeliverOrderJob
```

---

## Security

### HMAC validation

Shared-secret SHA-256 over the exact request body. Blocks forged “paid” webhooks and casual tampering. Rate limit (`payment-webhook`, 60/min per IP) runs **before** verify to blunt brute-force and flood.

### Authorization

| Surface | Mechanism |
| --- | --- |
| API orders | `auth:sanctum` + `OrderPolicy` (`view` / `cancel` / `refund`) |
| Admin panel | `auth` + `verified` + `admin` middleware (`is_admin`) |
| Product inventory edits | `ProductPolicy::update` |

Policies centralize rules — no `if ($order->user_id !== auth()->id())` in controllers. Admin short-circuit via `OrderPolicy::before()`.

AuthN ≠ AuthZ: Sanctum answers *who*; policies answer *may*.

### Sensitive data protection

| Never log / return | Safe to keep |
| --- | --- |
| Passwords, 2FA secrets | `order_id`, `user_id`, status enums |
| Apple ID credentials / delivery payload | Business events on `business` channel (JSON lines) |
| `PAYMENT_WEBHOOK_SECRET`, `X-Signature` | Non-secret gateway fields in `payments.gateway_response` |
| Bearer tokens in logs | Token *names* (User-Agent) for revoke UX |

Delivery simulation deliberately does not persist account credentials. Production would write them to an encrypted vault / one-time reveal store.

---

## Scaling (100k orders/day)

≈ 1.2 orders/sec average; peaks are higher. The modular monolith scales by isolating bottlenecks, not by premature service splits.

### Bottlenecks

| Hot path | Risk |
| --- | --- |
| Checkout `lockForUpdate` on popular SKUs | Lock wait under flash sales |
| Webhook + delivery dispatch | Worker lag if under-provisioned |
| Admin list queries | Missing indexes / N+1 (mitigated with eager loads) |
| Catalog reads | Solved by `products:list` cache — do **not** cache checkout stock |

### Database

- Keep write path short: one TX, one locked row, one insert, one decrement.
- Read replicas for admin/reporting; checkout/webhook stay on primary.
- Partition or archive old `orders` / `delivery_attempts` when tables grow.
- Connection pooling (PgBouncer / ProxySQL) before sharding.
- Unique indexes already protect idempotency and webhook dedupe under load.

### Queue workers

- Horizontal `queue:work` (or Supervisor/K8s) on Redis.
- Separate queues later: `payments` vs `delivery` so delivery latency does not block other jobs.
- Tune `--timeout` and Redis `retry_after` together.
- Alert on `failed_jobs` growth and queue depth; Horizon optional for ops UI.

### Caching

- Keep catalog cache; invalidate on product write / stock change (already wired).
- Never cache inventory availability for purchase decisions.
- Session/token lookups stay on Redis; optional Redis rate-limiter store under multi-node app.

### App tier

- Stateless PHP-FPM / Octane nodes behind a load balancer.
- Sticky sessions only if relying on cookie SPA auth; bearer API clients need none.
- Rate limits already cap checkout spam and webhook floods.

At 100k/day this shape holds. Microservices become relevant when *teams* or *deploy cadences* diverge — not when QPS is still modest.

---

## Decisions

| Decision | Why |
| --- | --- |
| **Modular monolith** | Clear module boundaries + one deployable. Shared DB/TX for checkout correctness without distributed sagas. |
| **Pessimistic locking** | Digital stock is scarce; oversell is unacceptable. Serialize on the product row. |
| **Redis (queue + cache)** | Low-latency jobs and catalog reads; Laravel-native drivers; no extra broker for this scale. |
| **Queues for delivery** | Isolates flaky/latency-prone provider work from webhook ACK. Enables retries without blocking HTTP. |
| **Not microservices** | Would split the TX boundary (checkout stock + order), force async consistency, multiply ops cost. Extract a service only when a module’s scaling or ownership truly diverges. |
| **Policies over inline checks** | One AuthZ source for API, services, and admin UI. |
| **API version in bootstrap** | Single `api/v1` prefix; modules stay version-agnostic. |
| **Sanctum for API / Fortify for web** | Token clients ≠ browser sessions; same User model. |
| **No Horizon in-repo** | Assignment scope; `queue:failed` is enough locally. |

---

## Demo Accounts

Seeded users (password for all: `password`):

| Role | Email | Access |
| --- | --- | --- |
| Admin | `admin@isib.test` | Admin panel (`/dashboard`), any-order Policy abilities via `is_admin` |
| Customer | `customer1@isib.test` | Own orders only |
| Customer | `customer2@isib.test` | Own orders only |
| Customer | `customer3@isib.test` | Own orders only |

Authorization uses the existing `is_admin` flag (`OrderPolicy::before`) — not a separate roles package.

---

## Database Seeding

Reset the local database and load the demo catalog/history:

```bash
php artisan migrate:fresh --seed
```

Or seed alone (empty tables expected):

```bash
php artisan db:seed
```

What you get:

| Domain | Examples |
| --- | --- |
| Products | اپل آیدی پریمیوم (stocked), اکانت توسعه‌دهنده اپل, اشتراک اپلیکیشن‌ها (low stock), اشتراک خانوادگی (out of stock) |
| Orders | pending, paid/processing, completed, delivery-failed, cancelled, payment-failed — across customers |
| Payments | succeeded + failed gateway rows |
| Delivery | successful attempt after a transient failure; three exhausted retries |

---

## Testing

### Strategy

Pest feature tests cover **assignment business behavior** only: HTTP + domain services + policies + jobs. No private-method unit tests, no framework scaffolding coverage, no admin UI smoke tests.

Why these scenarios matter: they are the money/inventory paths — oversell, double-charge via retries, forged webhooks, stuck deliveries, and cross-customer data leaks.

### Layout

```text
tests/Feature/
├── Checkout/
│   ├── SuccessfulCheckoutTest.php
│   ├── OversellPreventionTest.php
│   └── IdempotencyTest.php
├── Payment/
│   └── WebhookValidationTest.php
├── Delivery/
│   └── DeliveryJobTest.php
└── Authorization/
    └── OrderAuthorizationTest.php
```

### Commands

```bash
# All assignment tests
php artisan test

# Checkout (success + stock rejection)
php artisan test --filter=Checkout

# Oversell prevention
php artisan test --filter=Oversell

# Idempotency
php artisan test --filter=Idempotency

# Payment webhook HMAC
php artisan test --filter=Webhook

# Async delivery + retries
php artisan test --filter=Delivery

# Order policies
php artisan test --filter=Authorization
```

---

## Assignment Coverage

- [x] Safe checkout with database locking (`lockForUpdate` in checkout TX)
- [x] Oversell prevention test
- [x] Idempotency (`Idempotency-Key` + unique index + 409 on payload mismatch)
- [x] Payment webhook HMAC validation
- [x] Queue-based delivery (`DeliverOrderJob` after commit)
- [x] Retry strategy (3 tries, exponential backoff `[1, 5, 15]`)
- [x] Authorization policies (`OrderPolicy`)
- [x] Automated Pest feature tests

---

## API surface (quick ref)

| Method | Path | Auth |
| --- | --- | --- |
| `POST` | `/api/v1/auth/token` | public (throttled) |
| `GET` | `/api/v1/auth/user` | Sanctum |
| `POST` | `/api/v1/auth/logout` | Sanctum |
| `GET` | `/api/v1/products` | public |
| `POST` | `/api/v1/orders/checkout` | Sanctum + `Idempotency-Key` |
| `GET` | `/api/v1/orders`, `/api/v1/orders/{order}` | Sanctum + policy |
| `POST` | `/api/v1/orders/{order}/cancel\|refund` | Sanctum + policy |
| `POST` | `/api/v1/webhooks/payment` | HMAC `X-Signature` |

OpenAPI: `/docs/api` · JSON: `/docs/api.json` (local open; prod admins via `viewApiDocs`).

Admin UI: `/dashboard/*` (admin only) — orders, products (stock), payments, deliveries, business logs.
