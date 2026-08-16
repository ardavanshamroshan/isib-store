# آی‌سیب

فروشگاه دیجیتال اپل آیدی و اشتراک اپلیکیشن‌ها.

[English](README.md) · **فارسی**

مونولیت ماژولار لاراول: خرید ایمن نسبت به موجودی، وبهوک پرداخت با HMAC، تحویل غیرهمزمان با تلاش مجدد، مجوزدهی مبتنی بر Policy، صف و کش روی Redis، API با Sanctum و پنل مدیریت Livewire.

| لایه | انتخاب |
| --- | --- |
| زبان اجرا | PHP 8.3+ (محلی: 8.4) |
| فریم‌ورک | Laravel 13 |
| احراز هویت | Fortify (نشست وب) + Sanctum (توکن API) |
| رابط کاربری | Livewire 4 + Flux |
| پایگاه داده | MySQL 8+ (PostgreSQL از طریق Eloquent/Migration) |
| صف و کش | Redis |
| ماژول‌ها | `nwidart/laravel-modules` |
| تست و استایل | PestPHP / Pint |

## فهرست

- [خلاصه](#خلاصه)
- [نصب](#نصب)
- [تنظیم محیط](#تنظیم-محیط)
- [معماری](#معماری)
  - [نمودار سیستم](#نمودار-سیستم)
  - [مسئولیت ماژول‌ها](#مسئولیت-ماژولها)
  - [جریان درخواست‌ها](#جریان-درخواستها)
- [ساختار ماژول](#ساختار-ماژول)
- [پایگاه داده](#پایگاه-داده)
- [جریان خرید](#جریان-خرید)
- [استراتژی همزمانی](#استراتژی-همزمانی)
- [طراحی Idempotency](#طراحی-idempotency)
- [امنیت وبهوک پرداخت](#امنیت-وبهوک-پرداخت)
- [معماری صف](#معماری-صف)
- [امنیت](#امنیت)
- [مقیاس‌پذیری](#مقیاسپذیری-۱۰۰-هزار-سفارش-در-روز)
- [تصمیم‌های مهندسی](#تصمیمهای-مهندسی)
- [حساب‌های دمو](#حسابهای-دمو)
- [Seed پایگاه داده](#seed-پایگاه-داده)
- [تست](#تست)
- [پوشش تمرین](#پوشش-تمرین)
- [سطح API](#سطح-api)

---

## خلاصه

یک مرور ساده و روان از این‌که پروژه چیست و جزئیات هر بخش را کجا بخوانید.

آی‌سیب یک فروشگاه کوچک اما در حدواندازه‌ی محیط واقعی است که اپل آیدی و اشتراک اپلیکیشن می‌فروشد. مشتری سفارش می‌دهد، پرداخت می‌کند و حساب به‌صورت خودکار و در پس‌زمینه تحویل داده می‌شود. بخش جالبِ مهندسی، همان قول‌هایی است که سیستم درباره‌ی پول و موجودی نگه می‌دارد: هیچ‌وقت بیشتر از موجودی نمی‌فروشد، یک سفارش را دو بار پرداخت‌گیری یا تحویل نمی‌کند، و هیچ پیام پرداختی را که نتواند اصالتش را ثابت کند باور نمی‌کند.

**از کجا شروع کنم؟**

- تازه‌وارد هستید؟ از [نصب](#نصب) و [تنظیم محیط](#تنظیم-محیط) شروع کنید.
- تصویر کلی می‌خواهید؟ [معماری](#معماری) و [ساختار ماژول](#ساختار-ماژول) را بخوانید.
- به درستی و صحت اهمیت می‌دهید؟ قلب پروژه اینجاست: [جریان خرید](#جریان-خرید)، [استراتژی همزمانی](#استراتژی-همزمانی) و [طراحی Idempotency](#طراحی-idempotency).
- امنیت پول برایتان مهم است؟ [امنیت وبهوک پرداخت](#امنیت-وبهوک-پرداخت) و [امنیت](#امنیت) را ببینید.
- درباره‌ی تحویل کنجکاوید؟ [معماری صف](#معماری-صف).
- به فکر رشد و مقیاس هستید؟ [مقیاس‌پذیری](#مقیاسپذیری-۱۰۰-هزار-سفارش-در-روز) و [تصمیم‌های مهندسی](#تصمیمهای-مهندسی).

**تمرین چه می‌خواست و هر مورد کجاست؟**

_معماری — مونولیت ماژولار با مسئولیت‌های روشن و بدون انتزاع اضافی._

- [x] مونولیت ماژولار ← [معماری](#معماری)
- [x] مسئولیت‌های روشن ← [ساختار ماژول](#ساختار-ماژول)
- [x] بدون انتزاع غیرضروری ← [تصمیم‌های مهندسی](#تصمیمهای-مهندسی)

_پایگاه داده — ایندکس‌های درست، محدودیت‌های واقعی و تراکنش‌های ایمن._

- [x] ایندکس‌های مناسب ← [پایگاه داده](#پایگاه-داده)
- [x] محدودیت‌ها (Constraint) ← [پایگاه داده](#پایگاه-داده)
- [x] مدیریت تراکنش ← [استراتژی همزمانی](#استراتژی-همزمانی)

_امنیت — وبهوک امضاشده، دسترسی مبتنی بر Policy و محافظت از داده‌های حساس._

- [x] HMAC ← [امنیت وبهوک پرداخت](#امنیت-وبهوک-پرداخت)
- [x] Policyها ← [امنیت](#امنیت)
- [x] محافظت از داده‌های حساس ← [امنیت](#امنیت)

_قابلیت اطمینان — کارِ غیرهمزمان که تلاش مجدد دارد و هیچ‌وقت دوباره‌کاری نمی‌کند._

- [x] صف ← [معماری صف](#معماری-صف)
- [x] تلاش مجدد ← [معماری صف](#معماری-صف)
- [x] Idempotency ← [طراحی Idempotency](#طراحی-idempotency)

_تست — مسیرهای حیاتیِ کسب‌وکار با تست‌های Feature پوشش داده شده‌اند._

- [x] خرید، بیش‌فروشی، Idempotency، وبهوک، مجوزدهی ← [تست](#تست)

_مستندات — راه‌اندازی، تصمیم‌ها و پاسخ‌های مقیاس‌پذیری و امنیت._

- [x] راه‌اندازی، تصمیم‌های معماری، پاسخ مقیاس‌پذیری، پاسخ امنیت ← همین سند

---

## نصب

```bash
composer install
cp .env.example .env
php artisan key:generate

# فایل .env را ویرایش کنید (بخش تنظیم محیط)

brew services start redis
redis-cli ping              # PONG

php artisan migrate:fresh --seed
npm install && npm run build

# محلی: Herd → https://isib.test  یا  php artisan serve
composer run setup          # میان‌بر، بعد از آماده شدن .env
```

بررسی سلامت:

```bash
php artisan about           # Cache=redis, Queue=redis
php artisan test
vendor/bin/pint --test
```

---

## تنظیم محیط

مقادیر ضروری:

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

| متغیر | نقش |
| --- | --- |
| `AUTH_MODEL` | کلاس کاربر Eloquent (متعلق به ماژول؛ مقدار `App\Models\User` را باقی نگذارید) |
| `PAYMENT_WEBHOOK_SECRET` | کلید مشترک HMAC برای هدر `X-Signature` |
| `QUEUE_CONNECTION` / `CACHE_STORE` | در محیط غیرتست باید `redis` باشد |

اختیاری: برای PostgreSQL مقدار `DB_CONNECTION=pgsql` و پورت/اعتبارها را تنظیم کنید.

کارگر صف (پروسه جداگانه):

```bash
php artisan queue:work redis --tries=3 --backoff=1,5,15
```

---

## معماری

### نمودار سیستم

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

### مسئولیت ماژول‌ها

| ماژول | مالک چیست | مالک چه چیزی نیست |
| --- | --- | --- |
| **User** | هویت، توکن‌های Sanctum، `is_admin` | خرید و پرداخت |
| **Product** | کاتالوگ، موجودی، کش `products:list` | چرخه عمر سفارش |
| **Order** | خرید، Idempotency، وضعیت سفارش، لغو و بازپرداخت | رمزنگاری درگاه، سرویس تحویل |
| **Payment** | دریافت وبهوک، رکورد پرداخت، میدل‌ور HMAC | تغییر موجودی |
| **Delivery** | `DeliverOrderJob`، تلاش‌های تحویل، سرویس شبیه‌سازی | تأیید پرداخت |

مسیرهای API هر ماژول در `routes/api.php` خودش قرار دارد و یک‌بار از `routes/api.php` ریشه بارگذاری می‌شود، تا `apiPrefix: api/v1` در `bootstrap/app.php` به‌صورت یکنواخت اعمال شود. مسیرهای وب و پنل در `routes/web.php` می‌مانند.

قواعد کسب‌وکار در **Service** (هماهنگ‌سازی) و **Action** (یک عملیات مشخص) قرار دارند. صفحات Livewire و کنترلرها سبک می‌مانند.

### جریان درخواست‌ها

**خرید**

```text
POST /api/v1/orders/checkout  (+ Idempotency-Key, auth:sanctum)
  → throttle:checkout
  → CheckoutController → CheckoutService
      → جست‌وجوی Idempotency بیرون تراکنش
      → TX: جست‌وجوی دوباره → lockForUpdate(product) → بررسی موجودی
        → CreateOrderAction → decrementStock
  → OrderResource (201 | 200 | 409 | 422)
```

**وبهوک پرداخت**

```text
POST /api/v1/webhooks/payment  (+ X-Signature)
  → throttle:payment-webhook
  → VerifyPaymentWebhookSignature (HMAC روی بدنه خام)
  → PaymentWebhookService
      → TX: lockForUpdate(order) → upsert پرداخت بر اساس transaction_id
      → اولین موفقیت: payment=paid + delivery=processing
      → وضعیت نهایی paid/refunded در برابر شکست دیرهنگام عقب‌گرد نمی‌کند
      → DeliverOrderJob::dispatch()->afterCommit()
  → PaymentResource (پاسخ HTTP برمی‌گردد؛ تحویل غیرهمزمان است)
```

**تحویل**

```text
queue worker → DeliverOrderJob یکتا بر اساس order_id (tries=3, backoff 1/5/15s)
  → SimulatedAccountDeliveryService
  → موفق → status=completed + delivery_status=delivered + رکورد تلاش
  → خطا → تلاش ناموفق → retry
  → پایان تلاش‌ها → failed() → delivery_status=failed + failed_jobs
```

---

## ساختار ماژول

```text
Modules/<Name>/
├── app/{Http,Models,Services,Actions,Jobs,Policies,Providers,Observers,…}
├── database/{migrations,factories,seeders}
├── routes/{api.php,web.php}
├── resources/
├── config/
└── tests/
```

لایه Repository، CQRS و Event Sourcing استفاده نشده است. اول مرزها؛ الگوهای بیشتر فقط وقتی نیاز واقعی پیدا شود.

---

## پایگاه داده

| جدول | ماژول | توضیح |
| --- | --- | --- |
| `users` | User | هویت احراز هویت؛ `is_admin` |
| `products` | Product | `name`، `price decimal(12,2)`، `stock` |
| `orders` | Order | سه ستون وضعیت جدا؛ یونیک `idempotency_key`؛ اسنپ‌شات مبلغ |
| `payments` | Payment | یونیک `transaction_id`؛ JSON `gateway_response` (فقط فیلدهای غیرحساس) |
| `delivery_attempts` | Delivery | یونیک `(order_id, attempt_number)` |
| `personal_access_tokens` | Sanctum | توکن‌های API |
| `failed_jobs` | فریم‌ورک | جاب‌های شکست‌خورده نهایی |

**چرا سه ستون وضعیت:** پرداخت می‌تواند موفق باشد و تحویل شکست بخورد. یک enum نمی‌تواند این وضعیت را درست مدل کند.

**چرخه عمر سفارش:** خرید با `status=pending`، `payment_status=pending` و `delivery_status=pending` ساخته می‌شود. اولین وبهوک موفق فقط پرداخت را `paid` و تحویل را `processing` می‌کند. سفارش فقط پس از تحویل موفق `completed` می‌شود؛ پایان ناموفق تلاش‌ها وضعیت کلی را pending نگه می‌دارد و `delivery_status=failed` را برای رسیدگی اپراتور ثبت می‌کند.

**لغو و بازپرداخت:** لغو، ردیف سفارش و محصول را قفل می‌کند، سفارش تحویل‌نشده را cancelled می‌کند و دقیقاً یک واحد رزروشده را فقط یک بار به موجودی برمی‌گرداند. سفارش تحویل‌شده قابل لغو یا بازگرداندن به موجودی نیست و جاب تحویل سفارش لغوشده را رد می‌کند. بازپرداخت یک گذار مستقل و idempotent است که فقط از `payment_status=paid` مجاز است؛ این تکلیف وضعیت بازپرداخت را ثبت می‌کند اما به API واقعی بازپرداخت درگاه متصل نیست.

**ایندکس‌ها:** کلیدهای خارجی و ستون‌های وضعیت برای فیلترهای عملیاتی؛ `(user_id, created_at)` برای «سفارش‌های من»؛ کلیدهای یونیک برای Idempotency و جلوگیری از پردازش تکراری وبهوک.

```bash
php artisan migrate:status
php artisan test --compact --filter=DatabaseSchema
```

---

## جریان خرید

`CheckoutService` هماهنگ می‌کند و `CreateOrderAction` سفارش را می‌سازد.

1. بررسی Idempotency بیرون تراکنش → بازگشت سفارش موجود (بدون TX).
2. باز کردن تراکنش.
3. بررسی دوباره Idempotency داخل تراکنش.
4. `Product::…->lockForUpdate()`.
5. اطمینان از `stock ≥ 1`.
6. ساخت سفارش در وضعیت pending (مبلغ = اسنپ‌شات قیمت محصول).
7. `decrementStock()` که کش کاتالوگ را هم پاک می‌کند.

این منطق در کنترلر و Livewire قرار نمی‌گیرد.

```bash
php artisan test --compact --filter=CheckoutService
```

---

## استراتژی همزمانی

بدون قفل، دو خریدار می‌توانند هم‌زمان `stock = 1` را بخوانند و بیش‌فروشی رخ دهد.

| | بدبینانه (انتخاب پروژه) | خوش‌بینانه |
| --- | --- | --- |
| مکانیزم | `lockForUpdate()` داخل تراکنش خرید | ستون version و UPDATE شرطی |
| در تضاد | درخواست دوم موجودی به‌روز را می‌بیند | UPDATE صفر ردیف → تلاش مجدد |
| مناسب برای | آخرین واحد موجودی دیجیتال | کاتالوگ پرخوانش با نوشتن کم |

انتخاب بدبینانه چون بیش‌فروشی خطای سخت کسب‌وکار است. روی محصول پرتقاضا درخواست‌ها صف می‌شوند؛ درستی بر حداکثر توان عبوری آن ردیف ترجیح دارد.

```bash
php artisan test --compact --filter=Oversell
```

---

## طراحی Idempotency

کلاینت هدر `Idempotency-Key` را در خرید می‌فرستد.

| فراخوانی | نتیجه |
| --- | --- |
| اول | `201`، موجودی یکی کم |
| همان کلید و همان بدنه | `200`، همان سفارش، موجودی بدون تغییر |
| همان کلید با `product_id` متفاوت | `409` |
| همان کلید از کاربر دیگر | `403` توسط Policy |

دفاع لایه‌لایه:

1. جست‌وجو بیرون تراکنش — پاسخ ارزان به تلاش مجدد.
2. جست‌وجو داخل تراکنش — بستن پنجره رقابت قبل از قفل و کاهش موجودی.
3. ایندکس یونیک روی `orders.idempotency_key`.
4. مدیریت `UniqueConstraintViolationException` → بازگشت سفارش برنده.

بررسی سطح اپلیکیشن به‌تنهایی زیر بار همزمان کافی نیست.

```bash
php artisan test --compact --filter=CheckoutIdempotency
```

---

## امنیت وبهوک پرداخت

این اندپوینت عمومی است. تا وقتی HMAC تأیید نشود، بدنه غیرقابل‌اعتماد است.

```http
POST /api/v1/webhooks/payment
X-Signature: <hmac_sha256_hex_of_raw_body>
Content-Type: application/json

{"order_id":1,"transaction_id":"txn_123","status":"succeeded"}
```

- کلید: `PAYMENT_WEBHOOK_SECRET` → `config('services.payment_webhook.secret')`.
- میدل‌ور روی **بایت‌های بدنه خام** اعتبارسنجی می‌کند، نه JSON بازتولیدشده.
- امضای نبود یا نامعتبر → `401` قبل از Form Request و سرویس.
- یونیک بودن `transaction_id` تلاش‌های مجدد درگاه را idempotent می‌کند.
- هنگام اعمال وبهوک، ردیف سفارش قفل می‌شود؛ paid/refunded عقب‌گرد نمی‌کند و تحویل فقط یک بار ارسال می‌شود.
- امضا و کلید هرگز لاگ نمی‌شوند.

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

## معماری صف

تحویل غیرهمزمان است تا وبهوک سریع به درگاه پاسخ دهد.

| موضوع | انتخاب |
| --- | --- |
| درایور | Redis |
| جاب | `Modules\Delivery\Jobs\DeliverOrderJob` |
| ارسال | `afterCommit()` بعد از اولین پرداخت موفق |
| جلوگیری از تکرار | `ShouldBeUnique` با کلید `order_id` |
| تلاش و تأخیر | ۳ بار / `[1, 5, 15]` ثانیه |
| سقف‌ها | `$maxExceptions = 3`، `$timeout = 60` (کمتر از `retry_after` برابر ۹۰) |
| پایان تلاش‌ها | `failed()` → `orders.delivery_status = failed` + `failed_jobs` |
| Horizon | استفاده نشده — `queue:work` و `queue:failed` |

```bash
php artisan queue:work redis --tries=3 --backoff=1,5,15
php artisan queue:failed
php artisan queue:retry all
php artisan test --compact --filter=DeliverOrderJob
```

---

## امنیت

### اعتبارسنجی HMAC

SHA-256 با کلید مشترک روی بدنه دقیق درخواست. جلوی وبهوک جعلی «پرداخت شد» و دست‌کاری ساده را می‌گیرد. محدودیت نرخ (`payment-webhook`، ۶۰ در دقیقه به‌ازای IP) **پیش از** اعتبارسنجی اجرا می‌شود تا حملات حدس و سیل درخواست کم‌اثر شود.

### مجوزدهی

| سطح | مکانیزم |
| --- | --- |
| سفارش‌های API | `auth:sanctum` + `OrderPolicy` (`view` / `cancel` / `refund`) |
| پنل مدیریت | میدل‌ور `auth` + `verified` + `admin` (`is_admin`) |
| ویرایش موجودی محصول | `ProductPolicy::update` |

Policy قواعد را متمرکز می‌کند؛ شرط `if ($order->user_id !== auth()->id())` در کنترلر نوشته نمی‌شود. دسترسی مدیر با `OrderPolicy::before()` میان‌بر می‌خورد.

احراز هویت با مجوزدهی یکی نیست: Sanctum می‌گوید *چه کسی*، Policy می‌گوید *چه اجازه‌ای*.

### محافظت از داده‌های حساس

| هرگز لاگ یا برگردانده نمی‌شود | نگه‌داشتنش بی‌خطر است |
| --- | --- |
| گذرواژه، کلید دومرحله‌ای | `order_id`، `user_id`، مقدار enum وضعیت |
| اعتبارهای اپل آیدی و محتوای تحویل | رویدادهای کسب‌وکار روی کانال `business` (هر خط یک JSON) |
| `PAYMENT_WEBHOOK_SECRET`، `X-Signature` | فیلدهای غیرحساس درگاه در `payments.gateway_response` |
| توکن Bearer در لاگ | نام توکن (بر اساس User-Agent) برای مدیریت ابطال |

شبیه‌سازی تحویل به‌صورت عمدی اعتبارهای حساب را ذخیره نمی‌کند. در محیط واقعی این داده به مخزن رمزنگاری‌شده یا نمایش یک‌بارمصرف نوشته می‌شود.

---

## مقیاس‌پذیری (۱۰۰ هزار سفارش در روز)

حدود ۱.۲ سفارش در ثانیه به‌طور میانگین و اوج بالاتر. مونولیت ماژولار با جدا کردن گلوگاه‌ها مقیاس می‌گیرد، نه با تجزیه‌ی زودهنگام به سرویس.

### گلوگاه‌ها

| مسیر پرترافیک | ریسک |
| --- | --- |
| `lockForUpdate` روی محصول پرطرفدار | انتظار قفل در فروش ضربتی |
| وبهوک و ارسال جاب تحویل | تأخیر در صورت کم بودن کارگر |
| کوئری‌های لیست پنل | ایندکس ناکافی یا N+1 (با eager load کنترل شده) |
| خواندن کاتالوگ | با کش `products:list` حل شده — موجودی خرید **کش نمی‌شود** |

### پایگاه داده

- مسیر نوشتن کوتاه بماند: یک تراکنش، یک ردیف قفل‌شده، یک insert، یک کاهش موجودی.
- ریپلیکای خواندن برای پنل و گزارش؛ خرید و وبهوک روی نود اصلی.
- پارتیشن یا آرشیو `orders` و `delivery_attempts` با رشد داده.
- استخر اتصال (PgBouncer / ProxySQL) قبل از فکر کردن به شاردینگ.
- ایندکس‌های یونیک همین حالا Idempotency و تکرار وبهوک را زیر بار محافظت می‌کنند.

### کارگرهای صف

- افزایش افقی `queue:work` (Supervisor یا Kubernetes) روی Redis.
- تفکیک صف‌ها در آینده: `payments` و `delivery` تا تأخیر تحویل بقیه جاب‌ها را بلاک نکند.
- تنظیم هم‌زمان `--timeout` و `retry_after` در Redis.
- هشدار روی رشد `failed_jobs` و عمق صف؛ Horizon برای داشبورد عملیاتی اختیاری است.

### کشینگ

- کش کاتالوگ بماند و روی نوشتن محصول یا تغییر موجودی باطل شود (پیاده‌سازی شده).
- موجودی قابل فروش هرگز برای تصمیم خرید کش نشود.
- نشست و توکن روی Redis؛ در حالت چندنودی می‌توان محدودکننده نرخ را هم روی Redis برد.

### لایه اپلیکیشن

- نودهای بدون حالت PHP-FPM یا Octane پشت متعادل‌کننده بار.
- نشست چسبان فقط اگر به احراز هویت کوکی‌محور تکیه شود؛ کلاینت توکنی نیازی ندارد.
- محدودیت نرخ همین حالا سیل خرید و وبهوک را مهار می‌کند.

در حجم ۱۰۰ هزار سفارش در روز این ساختار پاسخ می‌دهد. میکروسرویس وقتی موضوعیت پیدا می‌کند که **تیم‌ها** و چرخه‌های انتشار از هم جدا شوند، نه وقتی نرخ درخواست هنوز متعادل است.

---

## تصمیم‌های مهندسی

| تصمیم | دلیل |
| --- | --- |
| **مونولیت ماژولار** | مرز روشن ماژول‌ها با یک واحد استقرار. تراکنش و پایگاه داده مشترک، درستی خرید را بدون Saga توزیع‌شده تضمین می‌کند. |
| **قفل بدبینانه** | موجودی دیجیتال کم است و بیش‌فروشی پذیرفتنی نیست. ترتیب‌گذاری روی ردیف محصول. |
| **Redis برای صف و کش** | جاب کم‌تأخیر و خواندن سریع کاتالوگ؛ درایور بومی لاراول؛ بدون بروکر اضافه در این مقیاس. |
| **صف برای تحویل** | کار کند و ناپایدار سرویس بیرونی از پاسخ وبهوک جدا می‌شود و تلاش مجدد بدون بلاک کردن HTTP ممکن می‌شود. |
| **نه میکروسرویس** | مرز تراکنش (موجودی و سفارش) شکسته می‌شد، سازگاری غیرهمزمان تحمیل می‌شد و هزینه عملیات چند برابر. جدا کردن سرویس فقط وقتی مقیاس یا مالکیت یک ماژول واقعاً واگرا شود. |
| **Policy به‌جای شرط درجا** | یک منبع مجوزدهی برای API، سرویس‌ها و پنل. |
| **نسخه API در bootstrap** | پیشوند `api/v1` یک‌جا؛ ماژول‌ها مستقل از نسخه می‌مانند. |
| **Sanctum برای API و Fortify برای وب** | کلاینت توکنی با نشست مرورگر یکی نیست؛ مدل کاربر مشترک است. |
| **بدون Horizon در مخزن** | خارج از دامنه تمرین؛ `queue:failed` برای محیط محلی کافی است. |

---

## حساب‌های دمو

کاربران Seed شده (رمز همه: `password`):

| نقش | ایمیل | دسترسی |
| --- | --- | --- |
| مدیر | `admin@isib.test` | پنل (`/dashboard`) و هر سفارش از طریق `is_admin` |
| مشتری | `customer1@isib.test` | فقط سفارش‌های خودش |
| مشتری | `customer2@isib.test` | فقط سفارش‌های خودش |
| مشتری | `customer3@isib.test` | فقط سفارش‌های خودش |

مجوزدهی با پرچم `is_admin` و `OrderPolicy::before` است — بسته نقش جداگانه نیست.

---

## Seed پایگاه داده

بازنشانی پایگاه داده محلی و بارگذاری داده دمو:

```bash
php artisan migrate:fresh --seed
```

یا فقط Seed (جداول خالی):

```bash
php artisan db:seed
```

| دامنه | نمونه |
| --- | --- |
| محصولات | اپل آیدی پریمیوم، اکانت توسعه‌دهنده اپل، اشتراک اپلیکیشن‌ها (موجودی کم)، اشتراک خانوادگی (ناموجود) |
| سفارش‌ها | pending، paid/processing، completed، delivery-failed، cancelled، payment-failed |
| پرداخت‌ها | موفق و ناموفق |
| تحویل | تلاش موفق پس از خطای موقت؛ سه تلاش ناموفق نهایی |

---

## تست

### استراتژی

فقط رفتار کسب‌وکار تمرین پوشش داده می‌شود: HTTP، سرویس دامنه، Policy و جاب. بدون تست متد خصوصی، اسکفولد فریم‌ورک یا دود UI پنل.

### ساختار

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

### فرمان‌ها

```bash
php artisan test
php artisan test --filter=Checkout
php artisan test --filter=Oversell
php artisan test --filter=Idempotency
php artisan test --filter=Webhook
php artisan test --filter=Delivery
php artisan test --filter=Authorization
```

---

## پوشش تمرین

- [x] خرید امن با قفل پایگاه داده
- [x] تست جلوگیری از بیش‌فروشی
- [x] Idempotency
- [x] اعتبارسنجی HMAC وبهوک پرداخت
- [x] تحویل مبتنی بر صف
- [x] استراتژی تلاش مجدد
- [x] Policyهای مجوزدهی
- [x] تست‌های خودکار Pest

---

## سطح API

| متد | مسیر | احراز هویت |
| --- | --- | --- |
| `POST` | `/api/v1/auth/token` | عمومی (با محدودیت نرخ) |
| `GET` | `/api/v1/auth/user` | Sanctum |
| `POST` | `/api/v1/auth/logout` | Sanctum |
| `GET` | `/api/v1/products` | عمومی |
| `POST` | `/api/v1/orders/checkout` | Sanctum + `Idempotency-Key` |
| `GET` | `/api/v1/orders`، `/api/v1/orders/{order}` | Sanctum + Policy |
| `POST` | `/api/v1/orders/{order}/cancel\|refund` | Sanctum + Policy |
| `POST` | `/api/v1/webhooks/payment` | HMAC با `X-Signature` |

مستندات OpenAPI: `/docs/api` · خروجی JSON: `/docs/api.json` (در محیط محلی باز؛ در تولید برای مدیران با گیت `viewApiDocs`).

پنل مدیریت: `/dashboard/*` (فقط مدیر) — سفارش‌ها، محصولات (موجودی)، پرداخت‌ها، تحویل‌ها و گزارش رویدادها.
