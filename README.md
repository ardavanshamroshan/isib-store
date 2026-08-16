# iSib

Online platform for selling Apple IDs and application subscriptions.

This repository is a **Senior PHP/Laravel Backend** technical assignment. Focus is production-quality backend design — concurrency, payment webhooks, queues, authorization, testing, and scalability — not CRUD scaffolding.

## Technology stack

| Layer | Choice |
| --- | --- |
| Language | PHP 8.3+ (local: 8.4) |
| Framework | Laravel 13 |
| Auth UI / scaffolding | Laravel Fortify + Livewire + Flux |
| Database | MySQL (PostgreSQL compatible via Eloquent/migrations) |
| Queue | Redis |
| Cache | Redis |
| Architecture | Modular monolith (`nwidart/laravel-modules`) |
| Tests | PestPHP |
| Code style | Laravel Pint |

> **Note:** The assignment brief mentioned Laravel 12. This project uses **Laravel 13** (current starter-kit baseline) with PHP `^8.3`. Behavior and APIs used remain standard Laravel; no downgrade.

## Requirements

- PHP 8.3+ with extensions: `pdo_mysql` (or `pdo_pgsql`), `redis` (phpredis), `mbstring`, `openssl`, etc.
- Composer 2
- MySQL 8+ **or** PostgreSQL 14+
- Redis 6+
- Node.js 20+ (frontend assets / Livewire Flux)

## Installation

```bash
# 1. Dependencies
composer install
cp .env.example .env
php artisan key:generate

# 2. Edit .env — set DB_* and confirm:
#    QUEUE_CONNECTION=redis
#    CACHE_STORE=redis
#    REDIS_HOST=127.0.0.1
#    AUTH_MODEL=Modules\User\Models\User
#    PAYMENT_WEBHOOK_SECRET=<long-random-secret>

# 3. Start Redis (example via Homebrew)
brew services start redis
redis-cli ping   # expect: PONG

# 4. Database
php artisan migrate

# 5. Frontend (starter UI)
npm install
npm run build

# 6. App
php artisan serve
# or Laravel Herd: https://isib.test
```

Shortcut (after `.env` is configured):

```bash
composer run setup
```

## Verify foundation

```bash
php artisan about
# Expect: Laravel 13.x, PHP 8.3+, Cache=redis, Queue=redis, Database=mysql|pgsql

php artisan test
# Expect: green

vendor/bin/pint --test
```

## Project purpose (scope)

Later stages add modular structure, inventory-safe checkout, idempotency, HMAC payment webhooks, queued delivery with retries, policies, rate limits, structured logging, caching, API docs, and a minimal admin panel.

**This foundation step intentionally contains no domain business logic.**

## Modular architecture

Lightweight modular monolith under `Modules/`:

| Module | Responsibility |
| --- | --- |
| User | Identity / customer concerns |
| Product | Catalog + inventory ownership |
| Order | Checkout + order lifecycle |
| Payment | Gateway + webhook handling |
| Delivery | Async account delivery |

Package defaults are used (`config/modules.php` unmodified), so each module follows the standard layout:

```
Modules/Order/
├── app/
│   ├── Http/Controllers/
│   ├── Models/
│   ├── Services/
│   ├── Actions/
│   ├── Jobs/
│   ├── Policies/
│   └── Providers/
├── config/
├── database/{migrations,factories,seeders}
├── resources/
├── routes/
└── tests/{Feature,Unit}
```

No repository layer, CQRS, or event sourcing — boundaries first, complexity later.

### Database schema (domain)

| Table | Module | Notes |
| --- | --- | --- |
| `users` | User | Auth identity (`Modules\User\Models\User`) |
| `products` | Product | `name`, `price`, `stock` |
| `orders` | Order | Separate `status` / `payment_status` / `delivery_status`; unique `idempotency_key` |
| `payments` | Payment | Gateway lifecycle; unique `transaction_id` |
| `delivery_attempts` | Delivery | Retry history; unique `(order_id, attempt_number)` |

#### Column decisions

**`products.price` — `decimal(12,2)`**  
Readable for the assignment. Stock safety comes from DB locking at checkout later, not from money-type tricks.

**`orders.amount` — snapshot**  
Stores price at checkout. Order totals must not change if `products.price` changes later.

**`orders.status` / `payment_status` / `delivery_status`**  
Three lifecycles on purpose. Gateway can succeed while delivery fails; one column cannot model that cleanly.

**`orders.idempotency_key` — nullable unique**  
Client sends the key. Unique constraint is the last line of defense against duplicate checkouts (not app checks alone).

**`payments.transaction_id` — nullable unique**  
Same gateway id must not create two payment rows when webhooks retry.

**`payments.gateway_response` — JSON denormalization**  
Keeps a copy of the gateway payload on the payment row for audit/debug. Avoids extra “payload” tables; never return this raw to clients.

**`delivery_attempts` — unique `(order_id, attempt_number)`**  
One row per try. Retry history stays queryable without overwriting the previous attempt.

#### Indexing (gist)

| Index | Why |
| --- | --- |
| `products.stock`, `products.name` | Low-stock / catalog filters |
| FK indexes (`user_id`, `product_id`, `order_id`) | Joins + ownership lookups |
| `orders.status`, `payment_status`, `delivery_status` | Admin/ops filters by lifecycle |
| `(orders.user_id, created_at)` | “My orders” newest-first |
| `(orders.status, created_at)` | Ops queues (pending list) |
| unique `idempotency_key` | Duplicate checkout guard |
| unique `transaction_id` | Idempotent webhook ingest |
| `(payments.order_id, status)` | Payment history for one order |
| unique `(order_id, attempt_number)` | Safe retry sequencing |
| `delivery_attempts.status` | Failed-delivery dashboards |

```bash
php artisan migrate:fresh
php artisan migrate:status
php artisan test --compact --filter=DatabaseSchema
```

#### Domain models

| Model | Module | Relations |
| --- | --- | --- |
| `Product` | Product | `hasMany` Order |
| `User` | User | `hasMany` Order (auth model via `AUTH_MODEL`) |
| `Order` | Order | `belongsTo` User/Product; `hasMany` Payment, DeliveryAttempt |
| `Payment` | Payment | `belongsTo` Order |
| `DeliveryAttempt` | Delivery | `belongsTo` Order |

Enums: `OrderStatus`, `OrderPaymentStatus`, `OrderDeliveryStatus`, `PaymentStatus`, `DeliveryAttemptStatus`.

**Auth model binding:** `config/auth.php` reads the Eloquent user class from `.env` (`AUTH_MODEL`). After moving User into the module, set:

```env
AUTH_MODEL=Modules\User\Models\User
```

Do not leave the old `App\Models\User` value — that class no longer exists.

Business rules stay out of models — live in Services (orchestration) and Actions (single operations).

```bash
php artisan test --compact --filter=DomainModels
```

#### Checkout flow

`CheckoutService` orchestrates; `CreateOrderAction` creates the order row.

1. Lock product row (`lockForUpdate`)  
2. Ensure stock ≥ 1 (after lock)  
3. `$this->createOrder->handle(...)` → pending order  
4. Decrement stock  

- Action is constructor-injected (not static / not `new`).
- Call via `handle()` for readability (not `__invoke`).
- Whole flow inside a DB transaction with pessimistic locking.
- Inventory consistency > throughput for last-item races.
- No controller logic.
- Idempotency enforced via `Idempotency-Key` + unique DB index.

```bash
php artisan test --compact --filter=CheckoutService

php artisan tinker
>>> $user = Modules\User\Models\User::factory()->create();
>>> $product = Modules\Product\Models\Product::factory()->withStock(1)->create();
>>> app(Modules\Order\Services\CheckoutService::class)->checkout($user, $product->id);
>>> $product->fresh()->stock; // 0 — second checkout must throw InsufficientStockException
```

**Manual concurrency (two terminals, same product, stock = 1):** both call `checkout` at once → one order, stock = 0, never `-1`.

#### Idempotency

Retries must not create a second order. Clients send:

```http
POST /api/v1/orders/checkout
Idempotency-Key: checkout-request-123
Content-Type: application/json

{"product_id": 1}
```

(Authenticated user required.)

| Call | Result |
| --- | --- |
| First | `201` + new order; stock decremented once |
| Same key + same payload | `200` + original order; no second row; stock unchanged |
| Same key + different `product_id` | `409` conflict |

Guards (why lookup runs twice):

| Step | Where | Why |
| --- | --- | --- |
| 1 | **Outside** the transaction | Fast replay: order already exists → return it without opening a TX or locking stock |
| 2 | **Inside** the transaction | Race safety: another request may have inserted the same key between step 1 and create; re-check before `lockForUpdate` / decrement so we never touch inventory on a duplicate |
| 3 | **Unique index** on `orders.idempotency_key` | Final integrity if two inserts still race |
| 4 | Catch `UniqueConstraintViolationException` | Loser of the unique race returns the winner’s order |

Outer-only would be unsafe under concurrency. Inner-only would be correct but waste a transaction on every retry.

HTTP responses use `OrderResource` (lists later: `OrderResource::collection(...)`).

Ownership of an existing idempotent order is authorized via `OrderPolicy::view` (`#[UsePolicy]` on `Order` + `Gate::authorize`). Same key + different `product_id` stays an idempotency `409`, not a policy denial.

#### Authorization (`OrderPolicy`)

Rules live in `Modules\Order\Policies\OrderPolicy` — **not** `if ($order->user_id !== auth()->id())` in controllers.

| Ability | Customer | Admin (`users.is_admin`) |
| --- | --- | --- |
| `view` | Own orders only | Any order |
| `cancel` | Denied | Any order |
| `refund` | Denied | Any order |

Registration: `#[UsePolicy(OrderPolicy::class)]` on `Order`. Admin short-circuit via `before()`. Routes use `can:view,order` (etc.) middleware; controllers call `$this->authorize(...)`.

```http
GET  /api/v1/orders/{order}
POST /api/v1/orders/{order}/cancel
POST /api/v1/orders/{order}/refund
```

| Concept | Meaning |
| --- | --- |
| Authentication | Who are you? (`auth:sanctum` bearer token) |
| Authorization | What may you do? (Policy / `can` / Gate) |
| Why Policy | One place for rules; reusable from HTTP, services, Blade; testable without copying `user_id` checks |
| Scaling roles | Extend `before()` / `isAdmin()` → roles/permissions later; abilities stay stable |

```bash
php artisan test --compact --filter=OrderAuthorization
```

Controller-only “if exists return” is not enough — two parallel requests can both pass the check before either inserts.

```bash
php artisan test --compact --filter=CheckoutIdempotency
```

#### Concurrency: pessimistic vs optimistic locking

Without locking, two checkouts can both read `stock = 1`, both create orders, and drive stock to `-1` (oversell).

| | **Pessimistic** (this project) | **Optimistic** |
| --- | --- | --- |
| Idea | Assume collision; lock row before change | Assume rare collision; detect conflict on write |
| Mechanism | `SELECT … FOR UPDATE` / `lockForUpdate()` | `version` column; update only if version matches |
| On conflict | Second request waits, then sees updated stock | Update affects 0 rows → retry or fail |
| Strength | Strong consistency for money/inventory | Higher throughput when collisions are rare |
| Cost | Contended rows queue (slower under hot SKUs) | Needs retry logic; still can lose last-item races if mishandled |

**This project uses pessimistic locking** in `CheckoutService`:

```php
Product::query()->whereKey($id)->lockForUpdate()->firstOrFail();
// then check stock → create order → decrement (same transaction)
```

**Why this choice**

- Domain is limited digital stock (last Apple ID / subscription unit).
- Oversell is a hard business failure, not a soft UX glitch.
- Interview-grade correctness: serialize on the product row, check stock *after* the lock, commit or roll back together with the order.
- Optimistic (`version`) is better for high-read / low-write catalogs; here the hot path is “last unit” checkout, so waiting on a lock is acceptable and simpler than retry loops.

Trade-off accepted: under many concurrent buyers of the *same* product, requests queue. Correct inventory beats max throughput.

```bash
php artisan test --compact --filter=Oversell
```

`OversellPreventionTest` proves stock = 1 → only one order, stock never negative. Default phpunit uses sqlite `:memory:` (weak `FOR UPDATE`); the suite uses a reliable multi-buyer contention simulation through `CheckoutService`.

#### Payment webhook (HMAC)

Gateway confirms payment via `POST /api/v1/webhooks/payment`. **Never trust the body until the signature is verified.**

```http
POST /api/v1/webhooks/payment
Content-Type: application/json
X-Signature: <hmac_sha256_hex>

{"order_id":1,"transaction_id":"txn_123","status":"succeeded"}
```

Sign with shared secret from env (`PAYMENT_WEBHOOK_SECRET` → `config('services.payment_webhook.secret')`):

```bash
# example signature (macOS / Linux)
BODY='{"order_id":1,"transaction_id":"txn_123","status":"succeeded"}'
SIG=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "$PAYMENT_WEBHOOK_SECRET" | awk '{print $2}')
curl -s -X POST "$APP_URL/api/v1/webhooks/payment" \
  -H "Content-Type: application/json" \
  -H "X-Signature: $SIG" \
  -d "$BODY"
```

**Postman:** Body = raw JSON (same bytes used for HMAC). Header `X-Signature` = `hash_hmac('sha256', rawBody, secret)`. Wrong/missing signature → `401` (middleware). Valid → Form Request validates fields → payment updated → `DeliverOrderJob` queued. Response via `PaymentResource`. Secrets/signatures are not logged.

| Concept | Notes |
| --- | --- |
| HMAC | Shared secret + payload → digest; only someone with the secret can forge a valid `X-Signature` |
| Why sensitive | Public URL; without verify, attacker marks orders paid / triggers delivery |
| Attacks blocked | Forged success webhooks, replay of unsigned bodies, casual tampering |

```bash
php artisan test --compact --filter=PaymentWebhook
```

#### Async account delivery (Redis queue)

After a successful payment webhook, `DeliverOrderJob` is **dispatched** (not run inline). The webhook returns immediately; a worker delivers the digital account in the background.

| Concern | Choice |
| --- | --- |
| Driver | Redis (`QUEUE_CONNECTION=redis`) |
| Job | `Modules\Delivery\Jobs\DeliverOrderJob` |
| Provider | `SimulatedAccountDeliveryService` — ~200ms latency, ~30% random failure |
| Tries | 3 |
| Backoff | `[1, 5, 15]` seconds (exponential) |
| Exhausted | `failed()` → `orders.delivery_status = failed` + row in `failed_jobs` |
| Caps | `$tries = 3`, `$maxExceptions = 3`, `$timeout = 60` (&lt; Redis `retry_after` 90) |
| Horizon | **Not installed** — use `queue:work` / `queue:failed` for local ops |

**Retry strategy:** provider throws → attempt row (`failed`) → job released with backoff → up to 3 attempts → `failed()` sets order `delivery_status=failed` and Laravel stores the payload in `failed_jobs`. No infinite loop: hard `$tries` / `$maxExceptions`.

**Failed job visibility (no Horizon):**

```bash
php artisan queue:failed          # list failed_jobs
php artisan queue:failed --id=…   # inspect one
php artisan queue:retry all       # re-queue
php artisan queue:flush           # discard (careful)
```

**Sync vs async:** Sync would call the provider inside the webhook HTTP request. Async puts work on Redis and lets a worker process it later — HTTP stays fast and failures retry without blocking the gateway.

**Why a background job:** Delivery has latency and flakiness. Coupling it to the webhook risks gateway timeouts, duplicate callbacks, and lost ACKs. Queue isolates that risk.

**Horizon (ops note, not used here):** Horizon would add a Redis-queue dashboard (throughput, wait time, failed jobs, balancing). We skip it for this assignment; `php artisan queue:work redis` + `queue:failed` cover the same path locally.

```bash
# process jobs (Redis must be up)
php artisan queue:work redis --tries=3 --backoff=1,5,15

# inspect / retry failures
php artisan queue:failed
php artisan queue:retry all
```

**Failure simulation**

1. Start a worker: `php artisan queue:work redis`
2. Fire a signed success webhook for a paid order
3. Watch worker: ~30% of attempts throw; Laravel retries with backoff
4. After 3 exhausted failures → order `delivery_status=failed`, rows in `delivery_attempts`, row in `failed_jobs`
5. Or force fail in tests by mocking `SimulatedAccountDeliveryService`

```bash
php artisan test --compact --filter=DeliverOrderJob
```

**Checklist**

- [x] Webhook HTTP does not wait on delivery (`Bus::fake` / response returns while job queued)
- [x] Success path → `delivered` + succeeded `delivery_attempts` row
- [x] Throw path → attempt recorded, exception rethrown for retry
- [x] `failed()` after exhaustion → `delivery_status=failed`
- [x] Already-delivered orders are no-ops
- [x] Forced 3 failures → `failed_jobs` + empty `jobs` table (no infinite retry)
- [x] Transient fail then success → delivered without looping forever

#### Rate limiting (checkout + webhook)

Laravel `RateLimiter` + `throttle:{name}` only — no extra packages. Named limiters in `AppServiceProvider`.

| Endpoint | Limiter | Key | Default | Why |
| --- | --- | --- | --- | --- |
| `POST /api/v1/orders/checkout` | `checkout` | auth user id (else IP) | **10 / min** | Stops order spam / inventory lock abuse; buyer-scoped so one user cannot exhaust another’s budget |
| `POST /api/v1/webhooks/payment` | `payment-webhook` | IP | **60 / min** | Public URL — caps HMAC brute-force / flood; higher than checkout so a real gateway can retry bursts |

**Why limits differ:** Checkout is authenticated and expensive (DB locks, stock). Webhook is unauthenticated and must still accept legitimate gateway retries, but forged signatures must burn an IP budget — throttle runs **before** HMAC verify.

Exceeded limit → **`429 Too Many Requests`**.

```bash
# checkout (after auth cookie/token)
for i in $(seq 1 12); do
  curl -s -o /dev/null -w "%{http_code}\n" -X POST "$APP_URL/api/v1/orders/checkout" \
    -H "Content-Type: application/json" -H "Idempotency-Key: rl-$i" \
    -H "Cookie: …" -d '{"product_id":1}'
done
# expect … 201/200 then 429

# webhook flood (invalid sig still counts)
for i in $(seq 1 65); do
  curl -s -o /dev/null -w "%{http_code}\n" -X POST "$APP_URL/api/v1/webhooks/payment" \
    -H "Content-Type: application/json" -H "X-Signature: guess-$i" \
    -d '{"order_id":1,"transaction_id":"x","status":"succeeded"}'
done
# expect 401s then 429
```

| Concept | Notes |
| --- | --- |
| AuthN vs rate limit | AuthN = who you are; rate limit = how often you may call — even valid users/IPs get 429 |
| Production value | Blunts credential stuffing on webhooks, checkout bots, accidental retry storms |
| Monitor after deploy | 429 rate by route, false positives from NAT/gateway IPs, checkout success vs throttle ratio |

```bash
php artisan test --compact --filter=ApiRateLimiting
```

#### Structured business logging

`App\Support\BusinessEventLogger` writes named events to a dedicated `business` channel (`storage/logs/business.log`) with safe context only. The channel uses Monolog’s `JsonFormatter`, so every record is one JSON object per line — greppable locally and ingestible by ELK/Datadog without a parser.

| Event | When |
| --- | --- |
| `order.created` | New order insert (`CreateOrderAction`) |
| `order.cancelled` | Cancel succeeds (`CancelOrderAction`) |
| `payment.received` | First successful payment webhook |
| `payment.failed` | Failed payment webhook |
| `delivery.started` | Delivery job attempt begins |
| `delivery.completed` | Account delivery succeeds |
| `delivery.failed` | Retries exhausted (`failed()`) |

**Never logged:** passwords, Apple ID credentials, payment secrets, HMAC signatures.

Example context shape: `{ event, order_id, user_id, status, … }`.

| Concept | Notes |
| --- | --- |
| Debug logs | Stack traces, “entered method X” — for engineers fixing bugs |
| Business logs | Domain timeline — for ops/support (“was payment received?”) |
| Production use | Reconstruct order lifecycle without DB archaeology |
| Later | Ship same JSON lines to ELK / Datadog / CloudWatch — no code change beyond log channel |

Admins read the channel at `/dashboard/logs` (sidebar → Developers → Business logs): monospace, LTR, whitespace-preserving JSON with syntax colors, plus download and clear actions. Reading and clearing are guarded by the `view-business-logs` gate.

```bash
php artisan test --compact --filter='BusinessEventLogging|BusinessLogPanel'
tail -f storage/logs/business.log | grep 'order.created\|payment.received\|delivery.'
```

#### Redis product catalog cache

`ProductCatalogService` caches the public catalog under `products:list` (Laravel Cache → Redis in production; array driver in tests).

| Cached | Not cached (intentionally) |
| --- | --- |
| `GET /api/v1/products` rows (`id`, `name`, `price`, display `stock`) | Inventory **availability** for checkout (live `lockForUpdate` in `CheckoutService`) |
| | Checkout / idempotency decisions |
| | Payment status / webhook outcomes |

**Invalidation:** `ProductObserver` forgets the key on `saved` / `deleted`. Checkout stock drops use `Product::decrementStock()` because Eloquent `decrement()` skips model events — that method forgets the list explicitly.

**Why:** catalog browsing is read-heavy and tolerates brief display lag. Selling decisions must never trust a cache — stale stock ⇒ oversell.

```bash
php artisan test --compact --filter=ProductCatalogCache
redis-cli GET '*products:list*'   # key shape depends on CACHE_PREFIX
```

Verify:

```bash
php artisan module:list
php artisan test --compact --filter=ModularArchitecture
```

## Quality tools

- **PestPHP** — feature/unit tests (`php artisan test`)
- **Laravel Pint** — PHP style (`vendor/bin/pint`)
- **Larastan** — static analysis (`composer run types:check`)

#### Critical domain Pest suite (Prompt 16)

Behavior tests (not private-method unit tests). Factories build state; HTTP/queue paths assert outcomes.

| Area | Required behavior | Primary tests |
| --- | --- | --- |
| Checkout | Success + insufficient stock | `CriticalDomainFlowsTest`, `CheckoutServiceTest` |
| Concurrency | No oversell on last unit | `CriticalDomainFlowsTest`, `OversellPreventionTest` |
| Idempotency | Same key → same order | `CriticalDomainFlowsTest`, `CheckoutIdempotencyTest` |
| Payment webhook | Bad HMAC → 401; good → pay + job | `CriticalDomainFlowsTest`, `PaymentWebhookTest` |
| Authorization | Stranger 403; admin OK | `CriticalDomainFlowsTest`, `OrderAuthorizationTest` |
| Delivery | Success; retries; terminal failed | `CriticalDomainFlowsTest`, `DeliverOrderJobTest` |

```bash
php artisan test --compact tests/Feature/CriticalDomainFlowsTest.php
php artisan test --compact
```

#### API authentication (Laravel Sanctum)

The JSON API (`/api/v1/*`) authenticates with **Sanctum bearer tokens**. The web app + admin panel keep their own session login (Fortify at `/login`) — the two flows are separate.

| Endpoint | Auth | Purpose |
| --- | --- | --- |
| `POST /api/v1/auth/token` | public (`throttle:6,1`) | Exchange `email` + `password` for a token; device name comes from `User-Agent` |
| `GET /api/v1/auth/user` | `auth:sanctum` | Current token owner |
| `POST /api/v1/auth/logout` | `auth:sanctum` | Revoke the current token |

Protected endpoints (orders) use `auth:sanctum`; the catalog, token issuance, and payment webhook stay public. Sanctum's guard also accepts a first-party session cookie (`sanctum.guard = ['web']`), so the browser SPA and mobile/API clients share one guard.

```bash
# 1. Get a token
curl -s -X POST "$APP_URL/api/v1/auth/token" \
  -H "Accept: application/json" \
  -H "User-Agent: iSib CLI/1.0" \
  -d "email=user@example.com&password=secret"

# 2. Call a protected endpoint
curl -s "$APP_URL/api/v1/orders" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

Missing/invalid token → `401`. Token brute-force is throttled at the issuance endpoint; wrong credentials return `422` with a constant message (never leaks whether the email exists).

```bash
php artisan test --compact --filter=ApiTokenAuth
```

#### API documentation (Scramble / OpenAPI)

[dedoc/scramble](https://scramble.dedoc.co) generates OpenAPI 3.1 from routes, Form Requests, API Resources, and a few attributes (`HeaderParameter`, `Response`) where inference cannot see custom headers.

| Surface | URL |
| --- | --- |
| Docs UI | https://isib.test/docs/api |
| OpenAPI JSON | https://isib.test/docs/api.json |

Documented: catalog, checkout, orders list/show/cancel/refund, and the payment webhook — the `/api/v1/*` surface only. Web UI routes (Fortify `/login`, Livewire `/dashboard/*` and `/settings/*`) are browser routes and intentionally stay out of the OpenAPI document.

Versioning: every API route is served under `/api/v1`, applied once via `apiPrefix` in `bootstrap/app.php`; module route files stay version-agnostic and are registered centrally from `routes/api.php`.

Access: open in `local`; elsewhere `viewApiDocs` allows admins (and the `testing` env for Pest).

```bash
php artisan test --compact --filter=ApiDocumentation
open https://isib.test/docs/api
```
