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

Verify:

```bash
php artisan module:list
php artisan test --compact --filter=ModularArchitecture
```

## Quality tools

- **PestPHP** — feature/unit tests (`php artisan test`)
- **Laravel Pint** — PHP style (`vendor/bin/pint`)
- **Larastan** — static analysis (`composer run types:check`)
