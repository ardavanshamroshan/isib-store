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

1. Find product  
2. Ensure stock ≥ 1  
3. `$this->createOrder->handle(...)` → pending order  
4. Decrement stock  

- Action is constructor-injected (not static / not `new`).
- Call via `handle()` for readability (not `__invoke`).
- Whole flow inside a DB transaction.
- No controller logic.
- Idempotency key accepted but not enforced yet.
- No `lockForUpdate` yet (race still possible).

```bash
php artisan test --compact --filter=CheckoutService

php artisan tinker
>>> $user = Modules\User\Models\User::factory()->create();
>>> $product = Modules\Product\Models\Product::factory()->withStock(2)->create();
>>> $order = app(Modules\Order\Services\CheckoutService::class)->checkout($user, $product->id);
>>> $product->fresh()->stock; // 1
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
