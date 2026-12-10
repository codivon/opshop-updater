# AI-CONTEXT — آپدیت‌سنتر (Project Handoff Document)

> **این فایل چیست؟** سند انتقال پروژه برای هوش مصنوعی (یا توسعه‌دهنده) جدید که می‌خواهد کار روی این پروژه را ادامه دهد.
> همه‌چیز که «در جریان پروژه» بودن نیاز دارد اینجاست: معماری، قرار دادها، سرویس‌ها، جریان پرداخت، گاتچاهای مهم و روش تست.
> This document is written primarily in Persian (the project's language) with English technical terms. All UI text, validation messages and domain logic are Persian/RTL.

---

## ۱. تصویر کلی پروژه

**آپدیت‌سنتر** — پنل مدیریت «مصرف‌کننده-محور» برای فروش و توزیع پکیج‌های نرم‌افزاری لاراول به مشتریان (agency-style update center):

- **پنل مدیریت** (`/admin/*`): مدیریت پروژه‌ها، پکیج‌ها، نسخه‌ها، طرح‌های قیمت، لایسنس‌ها، خریدها، مشتریان، اشتراک‌ها، کاربران، گزارش‌ها، لاگ‌ها، تنظیمات و درگاه‌های پرداخت.
- **فروشگاه عمومی** (`/` و `/packages/{slug}`): مشتریان پکیج‌ها را می‌بینند و **با «کد آپدیت» (update_code)** بدون ثبت‌نم خرید می‌کنند؛ پکیج رایگان → لایسنس فوری؛ پکیج پرداختی → انتقال به درگاه → صفحه نتیجه.
- **فروشگاه محصولات (پروژه‌های قابل‌فروش)** (`/products/{slug}`): 🆕 فروش مستقیم پروژه‌های آماده (اسکریپت، قالب، اپلیکیشن و…) — **خرید مهمان بدون هیچ ورود اطلاعات**، صفحه تکی با دیدگاه‌ها (تأیید مدیر)، نسخه‌بندی و دانلود ZIP توکنی. تب «پروژه‌ها» در صفحه اصلی فروشگاه + فیلتر دسته‌بندی/قیمت/جستجو/مرتب‌سازی روی هر دو تب.
- **API عمومی v1** (`/api/v1/*`): برای سیستم‌های لاراولیِ خودِ مشتریان — چک آپدیت، خرید، تأیید پرداخت، لایسنس، دانلود توکنی (۱۵ دقیقه). احراز هویت با همان `update_code` + هدر `X-Project-Url` (قفل دامنه).

**اصل مهم:** پنل کاملاً با **Livewire 3** بازنویسی شده (SPA با `wire:navigate`)، طراحی همه المان‌ها از صفر با Tailwind CSS 4 انجام شده و لایه API v1 دست‌نخورده مانده (backward-compat با کلاینت‌های موجود).

---

## ۲. استک و الزامات

| لایه | نسخه/ابزار |
|---|---|
| زبان | PHP **8.3+** (dev با 8.4.13) — Laravel **13** |
| فرانت‌اند | Livewire **3** + Alpine 3 + Vite 7 + Tailwind CSS **4** |
| فونت | Vazirmatn (ادمین + شاپ)، RTL کامل |
| دیتابیس | **SQLite** (`database/database.sqlite`) — قابلیت تغییر به MySQL از `.env` |
| پرداخت | **`shetabit/payment` v7.0.0 + `shetabit/multipay` v3.6.0 از packagist (vendor)** — نیازمند **PHP ^8.4** (هوست/dev 8.4.13) و Laravel ^12|^13 ✓؛ override لوکال `packages/shetabit/multipay/src/` فقط **۳ درایورِ غایب در upstream** را دارد (idpay/payir/walleta — psr-4: `Shetabit\Multipay\` به packages مپ است؛ کلاس‌های فقط-vendor از vendor لود می‌شوند) |
| تاریخ | `morilog/jalali` (helper: `verta_date()`) + `fa_num()` برای اعداد فارسی |
| UI | کامپوننت‌های Blade خودساخته (`resources/views/components/`) + رجیستری آیکون‌های Lucide inline |

**نصب:**
```bash
composer install
# .env و database.sqlite داخل بسته موجودند (APP_KEY آماده)
php artisan serve          # http://localhost:8000
# اگر خواستید دیتای دمو را از نو بسازید: php demo-seed.php
# تغییر CSS/JS: bun install && bun run build  (یا npm)
```

**ورود پنل:** `admin@panel.test` / `secret123` — **کد آپدیت مشتری دمو:** `1F61148198FD` (علی رضایی، active)، `DDE00593DD90` (مریم حسینی)، `C28ACDCDF536` (غیرفعال — برای تست خطا).

---

## ۳. مدل داده (خلاصه — جزئیات در `database/migrations/`)

- **Customer** (`customers`): name, email, phone, website_url, **update_code (کلید احراز هویت everywhere!)**, status.boot() → تولید خودکار کد ۱۲ کاراکتری hex.
- **Project** (`projects`): name, slug, description, status.
- **Update** (`updates`): project_id, title, **version**, type(major/minor/patch), status(draft/active/archived), description (متن ساده — به API می‌رود)، download_link, file_size, release_date, is_mandatory.
- **Package** (`packages`): project_id, name, slug, category, short_description, **description (HTML از CKEditor)**, thumbnail, is_free, default_price, status, sort_order, purchases_count. Relations: `latestVersion`, `activeVersions`, `activePricingPlans`, `images`. Accessor: `thumbnail_url` (fallback به `public/images/package-default.png`).
- **PackageVersion**: package_id, version, changelog/what_added/what_changed/what_fixed, file_path, file_hash(SHA256), file_size, min_php_version, min_laravel_version, dependencies(json), is_mandatory, status.
- **PackagePricingPlan**: package_id, name, description, duration_months (0=نامحدود), price, discount, **final_price**, is_one_time, is_active.
- **PackagePurchase**: package_id, version_id, pricing_plan_id, customer_id, license_id, **transaction_id**, callback_url, amount, gateway, payment_url, status(pending/paid/failed/refunded), paid_at, meta(json). `markAsPaid/Failed()`.
- **PackageLicense**: license_key(`PKG-...`), package_id, customer_id, purchase_id, **renewed_from**, status(active/revoked/expired), starts_at, expires_at, duration_months.
- **PackageDownloadToken**: token, license_id, version_id, customer_id, expires_at(+15m), used_at, ip.
- **Subscription**: customer_id, project_id, price, start/end/expires_at, status(active/expired/suspended), payment_status, **code** (کد آپدیت قدیمی سطح اشتراک), description.
- **Gateway** (`gateways`): key (یکی از ۱۱ کلید `config/general.php → supported_gateways`)، name, ordering, is_active. **GatewayConfig**: gateway_id, key, value (مثلا merchantId). helper سراسری: `get_gateway_configs($key)` از bootstrap/helpers.php.
- **Setting** (`settings`): key, value, type, group (general/email). `Setting::set()`.
- **Transaction**: جدول shetabit (`transactions`).

### 🆕 مدل محصولات قابل‌فروش (فروشگاه پروژه‌ها — Task 23)
- **Category** (`categories`): دسته‌بندی مشترک با `type` (`product` | `package`) و **ساختار درختی با `parent_id`** (nullOnDelete — Task 26). ۶ دسته پیش‌فرض محصول در مایگریشن seed می‌شود؛ دسته‌های قدیمی متنی پکیج‌ها هم در مایگریشن backfill به این جدول منتقل شده‌اند (`packages.category_id` + ستون قدیمی `category` برای سازگاری API هم‌زمان sync می‌شود). هِلپرهای سلسله‌مراتب: `subtreeIds()` (خود + همه زیردسته‌ها)، `inSubtree()` (ضد حلقه)، `pathLabel()`، `flatOptions($type, $excludeId)` (سلکت‌های پنل)، `shopTree($type)` (درخت فروشگاه با `shop_count` تجمیعی + `hierarchy_label`).
- **Product** (`products`): category_id, name, slug, short_description(TEXT), description(HTML CKEditor), thumbnail, price, discount(درصد), is_free, status(draft/active/archived), sort_order, sales_count, views_count. Accessorها: `final_price` (تخفیف‌خورده)، `is_effectively_free`، `rating` (میانگین دیدگاه‌های تأییدشده)، `thumbnail_url` (fallback به placeholder پکیج). ⚠️ در مدل Package رابطه دسته‌بندی `categoryModel()` است نه `category()` — چون ستون متنی `category` از قبل هست و attribute بر relation اولویت دارد.
- **ProductVersion**: product_id, version, type(major/minor/patch), changelog/what_added/what_changed/what_fixed, file_path (disk `local` → `storage/app/private/products/{slug}/`), file_hash(SHA256), file_size, is_mandatory, status, downloads_count, release_date.
- **ProductPurchase** (`product_purchases`): product_id, version_id, transaction_id, amount, gateway, payment_url, callback_url, status(pending/paid/failed/refunded), paid_at, meta(json). markAsPaid → `product->incrementSales()`. `createDownloadToken()` → توکن یک‌بارمصرف ۱۵ دقیقه‌ای.
- **ProductComment**: product_id, name (مهمان), email?, rating(1..5 nullable), body, status(pending/approved/rejected), approved_at, ip. نمایش در صفحه تکی فقط approved؛ ثبت همیشه pending → تأیید مدیر از پنل.
- **ProductDownloadToken**: token (`pdt_…`), product_id, product_version_id, purchase_id, expires_at(+15m), used_at (یک‌بارمصرف), ip.
- **جریان پرداخت محصول**: `PaymentService::createProductPayment()` (نکته resolveFormUrl سه‌گانه: PackagePurchase | SubscriptionOrder | ProductPurchase → مسیر امضادار `payment.form.product`) + `verifyProductPayment()`. کال‌بک مشترک `/payment/callback` در WebPaymentController سه نوع تراکنش را به ترتیب تشخیص می‌دهد: SubscriptionOrder → ProductPurchase → PackagePurchase. پیامک مدیر `admin_product_paid` هنگام فروش موفق.
- **خرید مهمان در صفحه تکی** (`Shop\ProductShow::buy`): رایگان → خرید paid فوری + ریدایرکت به `payment.result.product`؛ پولی → انتخاب درگاه (همان picker لوگودار مشترک `shop/partials/gateway-picker`) → درگاه → کال‌بک → نتیجه. صفحه نتیجه (`Shop\ProductPaymentResult`) دکمه دانلود با توکن تازه هر کلیک دارد + پیگیری خرید مهمان با شماره تراکنش (کامپوننت `Shop\PurchaseTrack` در تب پروژه‌های صفحه اصلی).

### 🆕 سیستم کد تخفیف (کوپن) — برای همه خریدها (پکیج/محصول/اشتراک)
- **DiscountCode** (`discount_codes`): `code` (یکتا، ذخیره با حروف بزرگ)، `type` (`percent` | `fixed`)، `value` (درصد ۱..۱۰۰ یا مبلغ ثابت تومان)، **`max_uses`** (null=نامحدود) + **`used_count`**، **`expires_at`** (null=بدون انقضا)، سه فلگ محدوده `applies_packages/products/subscriptions`، `is_active`، `notes`.
- **DiscountService::resolve($input, $context, $amount)** → `[ok, message, code, discount, final]`. همه چک‌ها: فعال‌بودن، انقضا، ظرفیت (`hasRemainingUses`)، محدوده (`appliesTo`). ⚠️ همیشه سمت سرور قبل از ایجاد خرید دوباره resolve می‌شود؛ پیش‌نمایش UI فقط نمایشی است.
- **مصرف شمارنده**: `DiscountCode::recordUsage()` — increment اتمیک با گارد ظرفیت (`used_count < max_uses`). فقط **یک‌بار** در هر خرید: مسیر پرداختی داخل `markAsPaid()` هر سه مدل خرید (با گارد idempotency `isPaid()` در برابر کال‌بک تکراری درگاه)، مسیر رایگان/تخفیف ۱۰۰٪ مستقیم بعد از `create` (چون از `markAsPaid` عبور نمی‌کند).
- **ستون‌های جدید در `package_purchases` و `product_purchases`**: `discount_code_id` (FK، nullOnDelete)، `original_amount` (مبلغ قبل از کوپن)، `discount_amount` — ⚠️ ستون `amount` از این به بعد **مبلغ نهایی بعد از تخفیف** است و درگاه بر همین مبنا شارژ/verify می‌کند (سایت‌های قدیمی با amount=۰ هم سازگارند چون discount_amount پیش‌فرض ۰). در `subscription_orders` فقط `discount_code_id` اضافه شد (ستون‌های amount/discount/final_amount از قبل بود)؛ snapshot کوپن داخل `meta.coupon` ذخیره می‌شود تا بعد از حذف کد هم گزارش بماند.
- **UI فروشگاه**: پارشیال مشترک `shop/partials/discount-field.blade.php` (قرارداد: پراپرتی‌های public `discountCode`/`appliedCode` + `#[Computed] appliedDiscount()` + اکشن‌های `applyDiscount()`/`removeDiscount()`)، در هر سه صفحه: package-show، product-show، subscriptions-index. تخفیف ۱۰۰٪ → مسیر رایگان («رایگان با کد تخفیف» + بدون نیاز به درگاه).
- **پنل ادمین**: `/admin/discounts` (`Livewire\Discounts\Index`) — CRUD مودال، تولید خودکار کد (بدون حروف مبهم)، فیلتر وضعیت (فعال/غیرفعال/منقضی/تکمیل‌ظرفیت)، شمارش استفاده از هر سه جدول خرید. لینک در سایدبار با آیکون `ticket-percent`.
- ⚠️ گاتچا: وقتی مبلغ مبنا صفر است (پکیج رایگان/طرح رایگان) کدِ تایپ‌شده نیمه‌کاره **نادیده** گرفته می‌شود نه خطا — تا جلوی دریافت رایگان گرفته نشود.

### 🆕 بدون دانلود مستقیم پکیج + پاسخ مدیر به دیدگاه‌ها + تست‌سوییته (Task 25)
- **دانلود مستقیم پکیج برای مشتری عمداً وجود ندارد** (مسیر/کنترلر `customer.package.download` حذف شد) — نصب فقط با «کد آپدیت» داخل فروشگاه‌ساز مشتری (جریان API). پروفایل مشتری جعبه راهنمای نصب دارد. ⚠️ دانلود **محصول** (پروژه قابل‌فروش) سر جایش است — آن خرید «دانلود فوری» است.
- **پاسخ مدیر به دیدگاه‌ها**: `comments.reply/replied_at` + `Comment::saveReply/removeReply/hasReply` + مودال پاسخ در `/admin/comments` + جعبه «پاسخ مدیر» در فروشگاه فقط برای دیدگاه‌های تأییدشده. آیکون `corner-up-left` به رجیستری اضافه شد.
- **فوتر فروشگاه**: جریان عادی سند (چسبیده به محتوا) — نه `mt-auto`/ویوپورت‌پین. `main` در لایه `pb-8` دارد؛ صفحات با `py` خودشان → `pt`.
- **تست‌ها**: `tests/Concerns/MakesShopData` (هلپر دیتا) + ۵۷ تست/۱۷۹ assertion روی خرید (محصول/پکیج/اشتراک)، کوپن، دیدگاه، CRUD ادمین — `php artisan test` باید کاملاً سبز بماند. `tests/TestCase.php` سراسری `RefreshDatabase` دارد.
- ⚠️ گاتچاهای رفع‌شده توسط تست: مسیر رایگان محصول `sales_count` را دستی زیاد می‌کند (از markAsPaid عبور نمی‌کند)؛ نرمال‌سازی کد تخفیف **قبل از** validate (یکتایی case-insensitive)؛ `PackagePricingPlan::final_price` با `discount_price=0` دیگر رایگان حساب نمی‌شود (فقط تخفیف ۰< و <قیمت معتبر است).
- ⚠️ «قیمت نمایشی پکیج» در فروشگاه (کارت + فیلتر رایگان/پولی + مرتب‌سازی) = ارزان‌ترین **طرح پولی** (final_price>۰) وگرنه `default_price`؛ طرح‌های رایگان (مثل «طرح آغازین») پکیج را رایگان جلوه **نمی‌دهند** — «رایگان» فقط وقتی `is_free` یا (بدون طرح پولی و `default_price≤0`) — پیاده‌سازی: partial کارت `livewire.shop.partials.package-card` + SQL `PackagesIndex::packageEffectivePriceSql()` (هردو هم‌ساز با صفحهٔ تک‌پکیج).
- ⚠️ تست‌ها با SQLite درون‌حافظه (`:memory:` از phpunit.xml) اجرا می‌شوند؛ مسیر درگاه واقعی (شِتابیت) در تست شبیه‌سازی نمی‌شود — شکست درگاه باید بدون سفارش یتیم باشد (تست شده).

---

## ۴. نقشه مسیرها

### وب (`routes/web.php`)
```
GET  /                              → Shop\Home            (فروشگاه — تب‌های پکیج‌ها/پروژه‌ها + فیلترها)
GET  /packages/{slug}               → Shop\PackageShow     (جزئیات + checkout)
GET  /products/{slug}               → Shop\ProductShow     (🆕 صفحه تکی محصول قابل‌فروش + دیدگاه‌ها)
GET  /payment/result/product/{purchase} → Shop\ProductPaymentResult (🆕 نتیجه خرید محصول + دانلود)
GET  /products/download/{token}     → ProductDownloadController (🆕 دانلود ZIP توکنی یک‌بارمصرف)
GET  /payment/callback              → WebPaymentController (بازگشت از درگاه، GET)
POST /payment/callback              → WebPaymentController (POST بانک، CSRF-exempt)
GET  /payment/result/{purchase}     → Shop\PaymentResult   (صفحه نتیجه)
GET  /get-update/{code}             → UpdateDownloadController (دانلود مستقیم آپدیت)
     + Auth::routes() (laravel/ui)
GET  /admin/...                     → ۱۴ صفحه Livewire پنل (auth middleware)
```

### API v1 (`routes/api/v1.php`)
```
GET  /api/v1/check-update?...                          → UpdateController@check
GET  /api/v1/download-update/{id}                      → UpdateController@download
GET  /api/v1/packages                                  → ApiPackageController@index    (پکیج‌های پروژه‌های مشتری)
                                                        ⭐ هر آیتم: is_purchased + purchased_license {license_key, expires_at, days_remaining, is_unlimited} (+ installed_license قدیمی)
                                                        ⭐⭐ هر آیتم (1405/07): subscription → null یا بلوک «رایگان با اشتراک فعال»:
                                                           {is_free_with_subscription, plan_name, plan_slug, subscription_expires_at,
                                                            days_remaining, free_months, license_key (اگر لایسنس فعال دارد)}
                                                        ⭐⭐ کنار meta: subscription_summary {has_active_subscription, plan_name, expires_at, days_remaining}
GET  /api/v1/packages/{slug}                           → show (+ is_purchased + purchased_license + installed_license + subscription)
POST /api/v1/packages/{slug}/purchase                  → purchase  body: {callback_url?, pricing_plan_id?, gateway?} → {payment_url, transaction_id, amount, gateway}
     (اگر رایگان: مستقیم {is_free, license_key, expires_at, download_token})
     ⭐⭐ (1405/07) اگر پکیج با اشتراک فعالِ طرح‌محور مشتری پوشش داده شود → بدون درگاه و بدون pricing_plan_id/callback_url:
        {is_free: true, via_subscription: true, plan, license_key, expires_at, days_remaining, download_token, message} — idempotent (لایسنس فعال موجود → همان برمی‌گردد)
     ⚠️ اگر پوشش نبود: pricing_plan_id الزامی (بدون آن → 422 «انتخاب طرح قیمت‌گذاری الزامی است.») و برای مسیر پولی callback_url الزامی (بدون آن → 422 «آدرس بازگشت (callback_url) برای پرداخت الزامی است.»)
POST /api/v1/payments/{transactionId}/verify           → verifyPayment → {paid, license_key, expires_at, days_remaining, download_token, signature, version}
GET|POST /api/v1/payments/callback                     → ApiPaymentCallbackController (بازگشت مرورگر؛ بدون callback_url → ریدایرکت به payment.result)
POST /api/v1/packages/{slug}/verify-license            → {valid, expires_at, days_remaining, version, signature, download_token}
GET  /api/v1/packages/{slug}/check-update?current_version= → {has_update, latest_version, changelog, ...}

--- طرح‌های اشتراک (1405/07) ---
GET  /api/v1/subscription-plans                        → ApiSubscriptionController@index (لیست طرح‌های فعال + پکیج‌های همراه)
POST /api/v1/subscription-plans/{slug}/purchase        → ثبت سفارش (callback_url + gateway?) — رایگان: {is_free, order_id, admin_status}
POST /api/v1/subscriptions/payments/{transactionId}/verify → تأیید پرداخت سفارش اشتراک
GET  /api/v1/my-subscriptions                          → {subscriptions, orders, ⭐free_packages: پکیج‌های رایگانِ طرح‌های فعال
                                                        + لایسنس فعال هر کدام {slug, name, free_months, free_label, subscription_plan, license_key, expires_at}}

--- دانلود پکیج خریداری‌شده (جدید ۱۴۰۵/۰۶/۳۱) ---
GET  /api/v1/packages/{slug}/download[?version=x.y.z]  → ⭐ دانلود مستقیم ZIP آخرین نسخه (یا نسخه خاص) با هدرهای احراز — برای proxy از سمت پروژه خریدار
POST /api/v1/packages/{slug}/download-url              → ⭐ ساخت لینک یک‌بارمصرف ۱۵دقیقه‌ای → {download_url, expires_in_seconds, version, file_size, file_hash} — لینک بدون هدر هم کار می‌کند (قابل قرار دادن در href)
GET  /api/v1/packages/download/{dlToken}               → فایل ZIP؛ ⭐ حالا بدون هدرهای احراز هم کار می‌کند (توکن خودش گواهی است) — سازگار با قبل (با هدر هم صحیح)
```
**احراز هویت API** (`PackageApiAuthService`): توکن از `Authorization: Bearer` یا `X-Project-Key` یا `?token=` → Customer با `update_code` + الزام هدر `X-Project-Url` (هوست باید با `customer.website_url` یا زیردامنه‌اش بخواند).

### ⭐ قرارداد یکپارچه‌سازی «پروژه فروشگاه» (store project مشتری)
پروژه فروشگاه مشتری باید برای هر مشتری (با update_code + website_url ثبت‌شده در پنل):
1. **لیست پکیج‌ها**: `GET /api/v1/packages` با هدرهای `Authorization: Bearer {update_code}` + `X-Project-Url: https://{مشتری-دامنه}`.
2. **نمایش دکمه**: برای هر آیتم اگر `is_purchased == true` → دکمه «دانلود» (نه «خرید»); `purchased_license.days_remaining` هم برای هشدار انقضای نزدیک. (طرح‌ها در `active_pricing_plans[]` با فیلدهای `price`/`discount_price` — `final_price` در JSON نیست.)
3. **دانلود**: دو راه —
   - ساده: `POST /api/v1/packages/{slug}/download-url` → بگذار `download_url` را مستقیم در `href` دکمه (مرورگر مشتری بدون هدر دانلود می‌کند؛ ۱۵ دقیقه/یک‌بار).
   - یا: `GET /api/v1/packages/{slug}/download` با هدرها از بک‌اند خودتان proxy کنید (برای شمارش/IP یا هر منطق دیگر).
4. **خرید/تمدید**: `POST /packages/{slug}/purchase` با Body: `{callback_url, pricing_plan_id, gateway?}`:
   - `gateway` اختیاری — درگاه فعال پنل (پیش‌فرض zarinpal)؛ برای تست کل جریان بدون پول واقعی: `local`.
   - پاسخ: `{payment_url, transaction_id, amount, gateway, purchase_id}` — **payment_url را فقط ریدایرکت کنید**: برای درایورهای URL (زرین‌پال) مستقیمِ بانک است؛ برای درایورهای فرم‌محور (به‌پرداخت و…) مسیر امضادار `payment/form/{id}` روی پنل است که فرم خود-ارسال را رندر می‌کند (نیازی به منطق اضافه سمت کلاینت نیست).
   - رایگان (is_free یا final_price≤0): `{is_free: true, license_key, expires_at, download_token}` — بدون درگاه.
   - ⭐⭐ **پکیج رایگانِ طرح اشتراک (1405/07):** اگر مشتری اشتراک فعالِ طرح‌محور دارد و پکیج در پکیج‌های همراهِ آن طرح است، همان `POST /packages/{slug}/purchase` را **بدون body** (بدون callback_url/pricing_plan_id/gateway) صدا بزنید:
     ```json
     {"is_free": true, "via_subscription": true, "plan": "اشتراک پایه", "license_key": "LIC-...",
      "expires_at": "2026-10-21 20:45:31", "days_remaining": 25, "download_token": "tok...",
      "message": "این پکیج با اشتراک فعال شما رایگان است."}
     ```
     idempotent است (لایسنس فعال موجود → همان کلید برمی‌گردد)؛ دانلود مثل بقیه مسیرها با download_token انجام می‌شود. برای تشخیص از قبل: در لیست/جزئیات پکیج، آیتم دارای `subscription.is_free_with_subscription=true` است؛ یا `GET /my-subscriptions → free_packages[].license_key` را بخوانید — اگر پر بود «نصب» است، اگر null بود با purchase همان‌جا رایگان نصبش کنید.
   - در بازگشت درگاه (GET/POST به callback_url شما با `transactionId`/`transaction_id`/`Authority`): سمت سرور `POST /api/v1/payments/{trx}/verify` را با هدرهای احراز صدا بزنید → `{paid, license_key, expires_at, days_remaining, download_token, signature, version}` → ذخیره در `installed_modules` (slug + license_key + license_expires_at + last_verified_at — همان چیزی که LicenseGuard مشتری می‌خواند). اگر لایسنس منقضی شده → همان خرید = تمدید.
   - ⚠️ برای درایور آزمایشی `local`: در فراخوانی verify پارامتر `?transactionId={trx}` را هم در query بفرستید (درایور local آن را از request می‌خواند؛ برای درگاه‌های واقعی بی‌اثر).
5. **کیت آماده**: پوشه `download/shop-payment-kit/` (۵ part + README-FA) برای پروژه فروشگاه مشتری + مرجع زنده `mini-services/shop-sim` (port 3001).
همه پاسخ‌های خطا فارسی‌اند: 403 «شما این پکیج را نخریده‌اید یا لایسنس شما فعال نیست.» وقتی لایسنس فعال نیست.

---

## ۵. جریان پرداخت (دو مسیر، یک سرویس)

### سرویس‌ها
- `PaymentService::createPayment(PackagePurchase $purchase, ?string $gateway = null)`:
  gateway پیش‌فرض `zarinpal`؛ `get_gateway_configs($gateway)` تنظیمات را از جدول gateways می‌خواند؛ callbackUrl = `$purchase->callback_url`؛ بعد از purchase با `transaction_id`/`gateway` آپدیت می‌شود؛ خروجی `payment_url`.
- `PaymentService::verifyPayment(string $transactionId, bool $renew = false)`:
  اگر pending → `Payment::via(...)->verify()`؛ موفق → `markAsPaid` + صدور لایسنس:
  `$renew` فقط از مسیر **وب** true می‌شود → `LicenseService::issueOrRenew` (اگر مشتری برای همین پکیج لایسنس active/expired دارد → `renewLicense`: انقضا جدید = انقضای قبلی + ماه‌های طرح، لایسنس قدیمی revoked، `renewed_from` ثبت می‌شود)؛ در API همان `issueLicense` مستقیم.
- مسیر رایگان (is_free یا final_price=0): بدون درگاه، خرید paid + لایسنس فوری.

### مسیر API (کلاینت لاراولی مشتری)
purchase با `callback_url` سایت خود مشتری → مشتری به درگاه می‌رود → درگاه برمی‌گردد به سایت مشتری → سایت مشتری `POST /payments/{trx}/verify` را صدا می‌زند → لایسنس/توکن می‌گیرد. (کال‌بک داخلی `/api/v1/payments/callback` فقط برای حالت بدون callback_url → به `payment.result` ریدایرکت می‌شود.)

### مسیر وب (فروشگاه)
checkout در `Shop\PackageShow::buy()`: کد آپدیت → Customer → گارد one_time (`hasCustomerUsed`) → رایگان؟ → لایسنس فوری + ریدایرکت به `payment.result` : خرید pending با `callback_url = route('payment.callback')` + gateway انتخابی → `createPayment($purchase, $gateway)` → ریدایرکت به `payment_url` (بانک) → بازگشت به `/payment/callback` (GET/POST، بدون CSRF) → `verifyPayment($trx, renew: true)` → ریدایرکت `/payment/result/{purchase}`:
- paid: پیام «پکیج «X» در پروژه شما تمدید شد (یا برای پروژه شما فعال شد) و می‌توانید از صفحه پکیج‌ها آن را دانلود کنید» + کلید لایسنس + انقضا (دکمه دانلود حذف شده — دانلود از صفحه پکیج‌های پروژه فروشگاه مشتری انجام می‌شود)
- failed: دلیل (`meta.fail_reason`) + تلاش مجدد؛ pending: دکمه «بررسی مجدد» → `recheck()`.

> **نکته:** درگاه‌ها در جدول `gateways` به‌صورت پیش‌فرض ۱۱ ردیف `is_active=0` دارند؛ برای فعال‌شدن خریدِ پرداختی باید در `/admin/settings/gateways` فعال + پیکربندی شوند. (در دمو فعال نیست — صفحه checkout پیام آمبر نشان می‌دهد.)
> درگateway «toman» داخل `get_gateway_configs` کد legacy به `auth()->user()->orders` دارد (از پروژه قبلی) — اگر فعالش کنید خطا می‌دهد؛ بقیه درگاه‌ها ساده‌اند.

---

## ۶. معماری فرانت‌اند

- **Vite** ورودی‌ها: `resources/css/app.css` + `resources/js/app.js` → خروجی `public/build` (هش‌دار، با manifest). بعد از هر تغییر JS/CSS: `bun run build`.
- **app.js** ماژول‌ها: `livewire-config` (CSRF + uri + progressBar)، `ckeditor`، `loading`؛ بعد `Alpine.data`ها (tabs/shell/toasts store) + eventهای `livewire:navigating/navigated` (نوار پیشرفت + initDarkMode) + `Livewire.start()`.
- **Layoutها**: `components/layouts/app` (پنل: سایدبار + هدر + دراور موبایل)، `components/layouts/guest` (لاگین/ریجیستر)، `components/layouts/shop` (فروشگاه: هدر sticky + فوتر + توست type-aware + گرادیان‌های `.shop-*` داخل بلاک style خودش).
- **کامپوننت‌های UI** (`components/`): btn (variants + **:loading** → wire:loading)، input، select، textarea، field (label+error)، modal (entangle)، tabs، badge، card، stat، avatar، empty، toggle، chart (SVG)، icon.
- **آیکون‌ها**: فقط از رجیستری `app/View/Components/Icon.php` (inline lucide). فهرست کامل در آن فایل؛ آیکون جدید = افزودن به مپ.
- **صفحه‌بندی RTL**: override در `resources/views/vendor/livewire/tailwind.blade.php` (نام‌گذاری مهم! Livewire 3 آن را با نام `livewire::tailwind` resolve می‌کند) → `$records->links()` خودکار RTL فارسی است.
- **توست**: trait `WithToasts` → `$this->toast('msg', 'error|warning|success')` → event → Alpine store → نمایش؛ در layoutهای guest/shop هم پشتیبانی می‌شود.
- **دارک‌مود**: کلاس `dark` روی html + localStorage؛ `initDarkMode()` در head برای جلوگیری از فلش.
- **SPA**: همه لینک‌های داخلی `wire:navigate` (به‌جز خروجی به بانک و دانلود).
- **CKEditor 4.25.1-lts** در `public/assets/ckeditor/` (self-hosted):
  - لودر lazy: `window.loadCkeditor()` (فقط با اولین باز شدن مودال اسکریپت تزریق می‌شود).
  - الگوی sync: `<x-ckeditor model="form.description" :value="..." />` → marker div بیرون از `wire:ignore` (با `data-editor-value` — Livewire آن را morph می‌کند) + textarea مخفی `wire:model` داخل `wire:ignore`؛ change → textarea.value + event `input` (Livewire property آپدیت می‌شود)؛ `Livewire.hook('morphed')` + MutationObserver روی marker → `setData` (server→ادیتور هنگام openEdit).
  - زبان fa، RTL، toolbar سفارشی (داخل `resources/js/ckeditor.js`).
  - ⚠️ **لایسنس**: نسخه-lts بدون کلید معتبر خودش را نابود می‌کند؛ در `ckeditor.js` یک placeholder key با کامنت گذاشته شده — برای پروداکشن کلید واقعی بخرید یا به 4.22.x متن‌باز سوئیچ کنید.
- **پیش‌نمایش آپلود تصویر**: Alpine `filePreview({multiple})` روی input فایل (فقط مودال ویرایش پکیج: thumbnail + gallery) — FileReader → data-URL.
- **لودینگ (جمع‌بندی UX):**
  - `resources/js/loading.js`: نوار پیشرفت (`.livewire-progress` در `document.head` — برای مقاومت به morph) روی **هر** commit (hook `Livewire.hook('commit')` + eventهای window `livewire:busy/idle`)؛ + auto-spinner/disabled روی هر دکمه wire:click/submit که :loading ندارد (رد دکمه‌های دارای `wire:loading.attr`).
  - در CSS: `[wire\:loading] { display:none }` چون باندل ESM لایووایر ۳ این استایل را تزریق نمی‌کند (bg مهم — بدون آن اسپینرها در حالت idle دیده می‌شوند).
  - دکمه‌های `x-btn :loading`: اسپینر `wire:loading` (مخفی پیش‌فرض) + آیکون عادی `wire:loading.remove`.

---

## ۶.۵ سیستم پیامک (Task 20)
- **SmsManager::send(templateKey, mobile, vars, loggable, once)** — تنها نقطه ارسال؛ هرگز Exception نمی‌دهد.
  - الگو: قالب از `sms_templates` (کلید + متن + variables + pattern_codes{driver}) → رندر → ارسال پترنی (اگر کد پترن درایور فعال ثبت شده) وگرنه متن خام (کاوه‌نگار/ملی‌پیامک) → ثبت در `sms_logs`.
  - `once:true` = idempotent برای callbackهای درگاه (تکرار صفحه کال‌بک → یک پیامک).
  - `notifyAdmin()` = کپی به `sms_admin_mobile` اگر `sms_notify_admin=1`.
- **۵ درایور** (`app/Services/Sms/Drivers/`): kavenegar (VerifyLookup + send.json)، melipayamak (REST BaseServiceNumber/SendSMS — بدون SOAP)، ippanel (patterns/pattern)، farazsms (api.iranpayamak.com/ws/v1/sms/pattern + Api-Key)، idehpardazan (RestfulSms UltraFastSend/direct).
- **تریگرها**: purchase_paid (WebPayment+ApiPaymentCallback)، subscription_paid (WebPayment)، subscription_activated (SubscriptionService::approve + DB::afterCommit)، subscription_renewed (grantFreeAccess وقتی لایسنس قبلی بود)، subscription_expiring/expired (فرمان `sms:check-subscriptions` روزانه ۹:00 — کران‌جاب schedule:run روی هاست لازم دارد).
- **تنظیمات**: تب «پیامک» در admin/settings (کلیدهای group=sms در جدول settings — helper `setting()` با کش ۶۰ثانیه).
- **UI**: admin/sms-templates (کارت‌گرید toggle+ویرایش+ارسال آزمایشی) + admin/sms-logs (جدول+مودال پاسخ خام).
- **قالب‌های سیستمی** (غیرقابل حذف): ۶ کلید بالا — متن/پترن‌ها قابل ویرایش.

## ۶.۶ رفع درگاه سامان (Task 20)
- خطای هاست اشتراکی «SOAP-ERROR: Parsing WSDL: Couldn't load from sep.shaparak.ir» → **SamanCached** (`config/payment.php map.saman`): WSDL با cURL(TLS1.2) دانلود → `WsdlCache` (storage/app/wsdl-cache، TTL ۲۴h، فقط importها لوکال می‌شوند — soap:address دست‌نخورده) → SoapClient با فایل لوکال.
- **درایور sep** (REST جدید — بدون SOAP): token از `onlinepg/onlinepg` + ریدایرکت `OnlinePG/OnlinePG` + verify `verifyTxnRandomSessionkey/ipg/VerifyTransaction`. در پنل: «سامان SEP (REST جدید)».
- `public/.user.ini` برای هاست CGI: upload_max_filesize=320M (رفع خطای «versionFile failed to upload»).
- آپلود تصویر: `ImageUploadService` حالا self-healing است (mkdir+chmod) و اگر public قابل نوشتن نبود → storage/app/public/uploads + سرو با روت `uploads/{path}` (UploadsServeController).

## ۶.۷ امنیت و امکانات (Task 41 — همه‌چیز از پنل قابل فعال/غیرفعال و شخصی‌سازی)
- **مرجع یکتا:** `App\Support\Features` — پیش‌فرض و خواندن همهٔ کلیدهای گروه‌های `security`/`features` از جدول settings. هر قابلیت یک کلید جداگانه دارد؛ پنل: `/admin/settings/security` (`Livewire\Settings\Security`، دو تب امنیت/امکانات، الگوی فرم Settings\Index). پیش‌فرض‌ها = رفتار قبلی (لایه‌های امنیتی روشن، قابلیت‌های جدید خاموش) → بعد از pull هیچ چیز عوض نمی‌شود.
- **گیت‌های امنیتی موجود:** کپچا (کلید اصلی `sec_captcha_enabled` + هر نقطه جدا: admin_login/admin_register/customer_login/comments/contact/checkout) + تلهٔ زمان قابل تنظیم (`sec_captcha_min_seconds` → `CaptchaService::minSeconds()`؛ فقط روی خودمیزبان اثر دارد)؛ هانی‌پات (`sec_honeypot_enabled`)؛ قفل تلاش‌ها (`Features::lockoutConfig($spot)` → وقتی خاموش سقف ۱٬۰۰۰٬۰۰۰) — در LoginController (پراپرتی‌ها در __construct)، CustomerLogin و CommentSection؛ هدرهای امنیتی (`sec_headers_enabled` + `sec_headers_hsts`).
- **کپچای چهاردرایوره (Task 70 + Task 81):** سؤال دیگر متنِ HTML نیست — تصویر PNG با نویز/چرخش از `CaptchaImageRenderer` (GD + فونت؛ **عرض بوم دینامیک** `widthFor()` برای عبارت‌های بلند تا ۳۶۰px؛ بدون GD/فونت → fallback). روت `GET /captcha/image` (`CaptchaImageController`، throttle 120/min، هدر no-store) سؤال را «مصرف نمی‌کند» فقط در نبود/انقضا می‌سازد. cache-busting با شمارندهٔ `captcha.version` در سشن (هر `fresh()` +1) — در src تصویر `?v=` است؛ تازه‌سازی Livewire/کلاسیک → نسخه بالا می‌رود → morph/redirect تصویر نو می‌آورد. پاسخ فقط در سشن است؛ سؤال متنی هرگز در HTML رندر نشود (تست گارد دارد).
- **ورود دومرحله‌ای مدیر (2FA):** `sec_2fa_enabled` (پیش‌فرض خاموش). جریان: `LoginController::authenticated()` → `TwoFactorService::issue()` (کد ۶ رقمی هش‌شده در کش ۱۰ دقیقه، ارسال از `sec_2fa_channel` = email|sms|both) → `Auth::logout()` + سشن `2fa:id` → صفحهٔ `/admin/two-factor` (`TwoFactorController`، view `auth/two-factor.blade.php`) → verify با RateLimiter ۵ تلاش/۵دقیقه → `loginUsingId`. ارسال مجدد ۱/min. ایمیل از `Mail::raw` (پیش‌نیاز: toggle `mail_use_settings` در تنظیمات ایمیل که config mail را در boot وصل می‌کند)؛ پیامک از قالب `admin_2fa_code` (مایگریشن seed) به `sms_admin_mobile`. اگر هیچ کانالی موفق نشد → کد در laravel.log (هشدار) تا مدیر قفل نشود.
- **نقش‌های مدیر:** `sec_roles_enabled` (پیش‌فرض خاموش!) → middleware `EnsureAdminRole` روی گروه admin (role=admin لازم؛ operator → 403). ⚠️ قبل از روشن‌کردن نقش خودتان را در صفحهٔ کاربران admin کنید (کاربران قدیمی seed بدون role = operator!). Users\Index از قبل role را set می‌کند + گارد آخرین admin.
- **حالت تعمیر:** `feat_maintenance_enabled` + پیام `feat_maintenance_message` → middleware سراسری `CheckMaintenance` (بعد از SecurityHeaders در bootstrap) → 503 view `maintenance.blade.php`. همیشه آزاد: admin/login/logout/register/password، api/*، payment/*، get-update/*، uploads/*، captcha/*، livewire/*، /up، customer login/logout + کاربر وب واردشده (ضد قفل‌شدن).
- **نوار اعلان فروشگاه:** `feat_announcement_*` (text/bg/color/link/link_text/dismissible) → تزریق در `components/layouts/shop.blade.php` بعد از header؛ رنگ‌ها inline-style با regex-hex sanitize؛ بستن با localStorage بر اساس هش محتوا (تغییر متن → دوباره ظاهر می‌شود).
- **صفحهٔ عمومی تغییرات (changelog):** `/changelog` (`Shop\Changelog` + view) — merge نسخه‌های active پکیج/محصول/قالب (هرکدام ≤۱۵۰ ردیف) مرتب‌شده با فیلتر نوع + صفحه‌بندی دستی LengthAwarePaginator. خاموش → 404 + لینک منوی فروشگاه هم مخفی.
- **شخصی‌سازی فروشگاه:** `site_name` (از قبل موجود) حالا در لایوت فروشگاه واقعاً اعمال می‌شود (title + برند هدر + فوتر)؛ فوتر: `feat_footer_text`/`feat_footer_description` (خالی = پیش‌فرض) + شبکه‌های اجتماعی `feat_social_telegram/instagram/whatsapp/email` (فقط http(s)/mailto؛ آیکون‌های instagram/youtube/wrench/megaphone/shield/user-check به Icon.php اضافه شدند).
- **اعلان پیامکی فروش per-area:** `SmsManager::notifyAdminSale($area, $templateKey, ...)` با کلیدهای `notify_sale_package|product|template|subscription` (پیش‌فرض روشن = رفتار قبلی) — همهٔ ۷ نقطهٔ فراخوانی (WebPaymentController ×۴، ApiPaymentCallbackController، ApiPackageController، ApiSubscriptionController) استفاده می‌کنند.

### 🆕 کپچای چنددرایوره + گارد IP پرداخت (Task 81)
- **درایورها (`CaptchaService::driver($spot)` → `Features::captchaDriver($spot)`):** `math` (ریاضی پیشرفتهٔ خودمیزبان — پیش‌فرض؛ تعداد عملوند ۲-۵ از `sec_captcha_math_operands` + عملیات مجاز جمع/ضرب/تفریق با toggles `sec_captcha_math_add|mul|sub`؛ تفریق همیشه نتیجهٔ نامنفی؛ ضرب سقف جواب ۹۹۹۹ را رعایت می‌کند چون verify فقط `\d{1,4}` می‌پذیرد) | `image` (تصویری حرف‌عددی — ۵ نویسه از الفبای بی‌ابهام `ALPHABET` بدون I/O/1/0؛ مقایسهٔ case-insensitive بعد از حذف نویسه‌های غیر الفبایی‌عددی) | `hcaptcha` | `turnstile` (توکن با API رسمی siteverify راستی‌آزمایی می‌شود؛ خطای شبکه = fail-closed).
- **فال‌بک امن:** درایور ابری بدون site-key یا secret → خودکار به math برمی‌گردد (فرم هرگز بدون کپچا نمی‌ماند).
- **نقاط (spot):** admin_login/admin_register (فرم کلاسیک — `new CaptchaRule($spot)`)/customer_login/comments/contact/checkout. هر `fresh()`/`verify()` الان spot می‌گیرد؛ `fresh()` بدون spot = math (سازگاری فراخوانی‌های قدیمی). روت refresh کلاسیک پارامتر `?spot=` می‌پذیرد (whitelist).
- **ویجت ابری در Blade (`x-captcha`):** prop جدید `spot`؛ برای ابری: اسکریپت رسمی با `@assets` (بارگذاری یک‌بار در wire:navigate) + رندر explicit + callback توکن را در `<input type="hidden" wire:model="captcha">` می‌ریزد (dispatch Event input) — توکن به‌صورت خودکار به پراپرتی Livewire می‌رسد. رندر مجدد با `livewire:navigated` + رویداد سراسری `cc-captcha-ready`. theme با کلاس dark ریشه.
- **گارد IP پرداخت (`App\Services\IranIpGuard`):** پرداخت فقط از IP ایران. تشخیص: ip-api.com (پرچم proxy/hosting = فیلترشکن/دیتاسنتر) → فال‌بک ipwho.is (فقط کشور). IP خصوصی/لوکال همیشه مجاز؛ نتیجهٔ هر IP ۱۰ دقیقه کش (`ipguard:md5`). قطعی سرویس‌ها: fail-open (پیش‌فرض) یا fail-closed با toggle `sec_payment_ip_guard_strict`. API استاتیک `check()` از کانتینر می‌گیرد (`app(static::class)->checkIp()`) تا در تست با `$this->swap(IranIpGuard::class, ...)` جایگزین شود.
- **نصب روی کامپوننت‌های پرداخت (trait `App\Livewire\Concerns\WithPaymentGuard`):** PackageCheckout/ProductShow/TemplateShow/PackageShow/Plans/SubscriptionsIndex — `initPaymentCaptcha()` در mount، `verifyPaymentCaptcha()` ابتدای pay/buy، `ensurePaymentIpAllowed()` فقط قبل از مسیر انتقال به درگاه (مسیر رایگان/کوپنِ کامل مستثنی). مودال هشدار `<x-vpn-guard-modal wireModel="showVpnModal" retryMethod="pay|buy">` (آیکون shield-off + راهنمای گام‌به‌گام + دکمهٔ تلاش دوباره) به هر ویو اضافه شد. کپچای فرم پرداخت با `<x-captcha spot="checkout" wireTarget="captcha" refreshWire="refreshCaptcha">` و گیت ویو `Features::captcha('checkout')`.
- **پنل امنیت:** کارت «ربات‌گیر» هر نقطه را toggle + select «نوع کپچا» دارد؛ کارت «کپچاهای ابری و پیکربندی ریاضی» کلیدهای hCaptcha/Turnstile + تعداد عملوند + عملیات؛ کارت «گارد IP پرداخت» toggle + strict + توضیح. validation: حداقل یک عملیات ریاضی باید مجاز بماند.

## ۶.۸ تنظیمات برنامه‌نویس (Task 72 — ابزارهای محیط/کش/مایگریشن از پنل)
- **صفحه:** `/admin/settings/developer` (`Livewire\Settings\Developer` + ویو `livewire/settings/developer.blade.php`، سایدبار «سیستم»). دسترسی: علاوه بر میان‌افزار پنل، هر اکشن با `authorizeDeveloper()` فقط برای role=admin (حتی وقتی `sec_roles_enabled` خاموش است) — operator → 403.
- **🆕 Task 73 — گوست به‌جای 403:** درخواست‌های POST کامپوننت‌های Livewire به `/livewire/update` از میان‌افزار `auth` پنل عبور نمی‌کنند؛ اگر سشن مرده باشد (تب باز منقضی، flush استور سشن روی هاست، کوکی گم‌شده) قبلاً 403 گمراه‌کننده می‌داد. حالا `authorizeDeveloper(): bool` — گوست → `Log::warning` + توست + `redirect(route('login'), navigate: true)` → false (اکشن‌ها با `if (! $this->authorizeDeveloper()) return;` گارد می‌شوند)؛ کاربر واردشدهٔ غیرمدیر → 403 واقعی. گزارش «ارور ۴۰۳ پس از پاک‌سازی کش» روی هاست = سشن مرده؛ اگر در `storage/logs` ردی نبود، درخواست اصلاً به لاراول نرسیده (فایروال/CDN هاست).
- **نجات سشن پس از flush:** `runCacheCommand()` بعد از `cache:clear` سشن کاربر جاری را `session()->save()` می‌کند (هاست‌هایی که سشن روی همان استور کش است — redis/memcached/SESSION_DRIVER=cache).
- **محیط/دیباگ → نوشتن مستقیم در `.env`:** سرویس `App\Support\EnvEditor` (مسیر تزریق‌شدنی — در تست با `$this->app->instance(EnvEditor::class, new EnvEditor($tmp))` تا `.env` واقعی لمس نشود). بعد از نوشتن: `config([...])` فوری + `refreshConfigCache()` — اگر `bootstrap/cache/config.php` موجود بود `config:clear`+`config:cache` (در محیط testing این تابع return می‌کند تا مقادیر phpunit در کش واقعی پروژه نوشته نشود!).
- **مایگریشن‌های در انتظار:** پراپرتی محاسبه‌شده `getPendingMigrationsProperty()` — تفاوت فایل‌های `database/migrations` با جدول `migrations` (اگر جدول نبود، همه pending). **بخش فقط وقتی رندر می‌شود که حداقل یک مایگریشن pending باشد** (شرط `count($pendingMigrations) > 0` در ویو). دکمهٔ «اجرای مایگریشن (php artisan migrate)» → `Artisan::call('migrate', ['--force' => true])` + در صورت toggle روشن `db:seed --force`. خروجی در `$migrateOutput` (public) و کد-باکس زیر کارت نمایش داده می‌شود (حتی بعد از مخفی‌شدن بخش).
- ⚠️ **گاتچا حیاتی:** پراپرتی محاسبه‌شدهٔ Livewire درون‌درخواستی کش می‌شود (`requestCachedValue ??=`) — چون `runMigrations()` قبل از اجرا `$this->pendingMigrations` را می‌خواند، رندر بعدی مقدار کهنه برمی‌گرداند و بخش مخفی نمی‌شد؛ راه‌حل: `unset($this->pendingMigrations);` بعد از اجرا (handleMagicUnset کش را می‌ریزد).
- **کش‌ها:** `clearCache('app'|'config'|'route'|'view'|'all')` — یک اکشن با پارامتر (map ثابت CACHE_TARGETS). بهینه‌سازی: `optimize()` = config/route/view:cache (در testing فقط view:cache). دکمه‌های کش = دکمه‌های سفارشی با `wire:target` دقیق هر پارامتر.

## ۶.۹ سئوی مرکزی + مجوزهای فوتر (Task 82)

- **هسته**: `App\Support\Seo` — متاهای هر درخواست (title/description/canonical/robots/OG/Twitter/JSON-LD) + robotsTxt()/llmsTxt()/llmsFullTxt() + schema سازنده‌ها؛ تنظیمات گروه `seo` (کلیدها در `Seo::DEFAULTS`) از پنل `/admin/settings/seo` (Livewire `Settings\SeoSettings`) مدیریت می‌شود.
- **لایوت**: `components/seo-head.blade.php` همهٔ تگ‌ها را می‌چاپد؛ title لایوت فروشگاه از Seo می‌آید؛ فایل فیزیکی robots.txt حذف شد؛ روت‌ها: `sitemap.xml`, `robots.txt`, `llms.txt`, `llms-full.txt` (SeoController؛ sitemap کش ۳۰دقیقه).
- **سئوی هر رکورد**: فیلدهای `meta_title/meta_description` روی packages/products/templates (مایگریشن 2026_11_17) + فرم ویرایش هر سه بخش پنل؛ خالی = خود رکورد.
- **noindex خودکار**: همهٔ روت‌های غیرفروشگاهی (پرداخت/ورود/پنل/دانلود) با `Seo::isIndexableRoute`؛ لایوت guest هم متای noindex ثابت دارد.
- **مجوزهای فوتر**: تنظیم `footer_badges` (JSON فهرست: type=image|code, title, image, code, link, enabled) در تب فوتر «صفحهٔ اصلی فروشگاه» (کامپوننت `Settings\HomePage` با پراپرتی `$badges` + اکشن‌های addFooterBadge/removeFooterBadge/moveFooterBadge؛ آپلود با `ImageUploadService::uploadFooterBadgeImage` → `uploads/footer-badges/`)؛ رندر در لایوت فروشگاه از `HomePage::badges()`؛ **سازگاری**: تا وقتی فهرست خالی است کد اینماد قدیمی (`footer_enamad_code`) خودکار به‌عنوان یک آیتم کد نمایش/وارد می‌شود.
- **کلید امضای لایسنس**: صفحهٔ مستقل حذف شد؛ تب دوم «تنظیمات برنامه‌نویس» (`/admin/settings/developer`) — منطق از `LicenseKey` قدیم به `Developer` منتقل شد؛ روت `admin.settings.license-key` فقط redirect است.

## ۶.۱۰ رزرو تمدید (Task 87 — خرید مجدد در حالِ اعتبار)

- **قاعده**: خرید مجدد همان پکیج/طرح وقتی مشتری اعتبار فعال دارد → تا ۵ روزِ پایانی مسدود (پیام دقیق: نام طرح + روزهای مانده)؛ در پنجرهٔ ۵ روزه (`RenewalService::WINDOW_DAYS`) خرید مجاز اما «رزرو»: پول پرداخت می‌شود ولی لایسنس/اشتراک جدید پس از پایان دورهٔ فعلی صادر می‌شود.
- **هسته**: `App\Services\RenewalService` — `evaluatePackageRenewal` / `evaluateSubscriptionRenewal` (گارد ورودی) + `packageReservationPayload` / `subscriptionReservationPayload` (payload رزرو) + `activateReservedPurchase` / `activateReservedSubscription` (فعال‌سازی) + `pageNoticeForPackage` / `pageNoticeForPlan` (بنر نمایشی). همهٔ مسیرهای خرید (PackageShow::buy، ApiPackageController::purchase، SubscriptionService::purchase) از evaluate عبور می‌کنند.
- **ذخیرهٔ رزرو**: ستون‌های اختصاصی — `package_purchases.reserved_activate_at/reserved_source_license_id/reserved_activated_at` + `subscriptions.reserved_activate_at` (مایگریشن 2026_11_18_000001) + `Subscription::STATUS_RESERVED` — **هرگز متا JSON برای کوئری‌های کالکسیون** (گاتچای ۷۱). سفارش اشتراکِ رزرو در `order.meta.renewal` هم snapshot دارد (source_subscription_id/activate_at).
- **فعال‌سازی خودکار**: کالکسیون `renewals:activate` (هر دقیقه، withoutOverlapping) — لایسنس/اشتراک جدید از «زمان پایان دورهٔ فعلی» شروع می‌شود (بدون هدررفتن روزها) + پیامک `package_renewal_activated` / `subscription_activated` + idempotent (اجرای مجدد = null). اگر هنگام فعال‌سازی لایسنس/اشتراک فعالِ دیگری (غیر مبدا) موجود باشد → رزرو بسته می‌شود (meta activation_skipped / status=expired).
- **پیامک‌های جدید** (مایگریشن 2026_11_18_000002 + `SmsTemplate::SYSTEM_KEYS`): `package_reserved`، `package_renewal_activated`، `subscription_reserved` — متن/کد پترن از پنل «پیامک‌ها ← قالب‌ها» قابل ویرایش؛ جای پترن هر درایور همان‌جا پر می‌شود.
- **نمایش در UI**: بنر وضعیت در صفحهٔ پکیج (`renewalNotice` computed — رنگ‌ها: blocked=amber، window=emerald، reserved=violet) + قفل دکمهٔ خرید؛ بنر/قفل روی کارت طرح‌ها در اشتراک‌ها (`renewalNotices`)؛ کارت «خرید رزروشده» در صفحهٔ نتیجهٔ پرداخت؛ بج «رزروشده» در پروفایل مشتری؛ پاسخ‌های API: `reserved`/`activation_at`/`message` + 422 برای مسدود.

## ۶.۱۱ پروندهٔ مشتری + مودال محدودیت خرید (Task 88)

- **پروندهٔ مشتری** `/admin/customers/{customer}` (`admin.customers.show` → `App\Livewire\Customers\Show`): هویت مشتری + کد آپدیت قابل‌کپی، ۶ KPI (مجموع/پکیج/قالب/اشتراک/لایسنس فعال/اشتراک فعال)، ۲ نمودار (تفکیک نوع + روند ۱۲ماه)، جدول‌های تفکیک‌شده با اسکرول (`max-h-96 overflow-y-auto`) و مودال‌های مدیریت. **حسابداری ضد دوبارشماری** (مثل صفحهٔ درآمد): اشتراک = SubscriptionOrder(paid) + Subscription دستیِ paid بدون order. ⚠️ خرید «محصول» به مشتری گره نمی‌خورد (ProductPurchase بدون customer_id — مهمان‌محور) → در پرونده نمایش داده نمی‌شود.
- **مدیریت از پرونده**: اشتراک (افزودن دستی/از طرح با انتخاب مدت + صدور لایسنس پکیج‌های همراه از طریق `SubscriptionService::grantFreeAccess` / ویرایش / حذف / ±ماه سریع)، لایسنس پکیج (صدور دستی با generateKey / ویرایش انضا+وضعیت / ±ماه / ابطال↔فعال / حذف)، لایسنس قالب (ابطال↔فعال / حذف)، سفارش در انتظار (تأیید با `SubscriptionService::approve` / رد با دلیل). همهٔ اکشن‌ها با `customer_id !== $this->customer->id → abort(404)` گارد مالکیت دارند. ⚠️ اشتراک **رزروشده** قابل ویرایش/±ماه نیست (status=reserved + reserved_activate_at → جریان فعال‌سازی خودکار Task 87 را خراب می‌کند) — فقط حذف مجاز است.
- **مودال محدودیت خرید مجدد** (`x-renewal-modal` + trait `WithRenewalModal`): پیام مسدود/رزرو با آیکون، چیپ‌های طرح/روزمانده/تاریخ فعال‌سازی و دکمه‌ها. دو مسیر ورود: ① اکشن buy (پکیج/طرح/checkout طرح‌ها) → `openRenewalModal(evaluate...('package'|'plan'))` از روی payload غنی‌شدهٔ RenewalService (کلیدهای `reason` + `activate_at` + object زمینه اضافه شد — additive)؛ ② دکمهٔ قفل‌شدهٔ خرید (package-show + subscriptions-index) دیگر disabled نیست → `showRenewalInfo()` / `showRenewalInfo(planId)` از روی `pageNoticeFor*` مودال باز می‌کند (`openRenewalModalFromNotice`). آیکون‌های استفاده‌شده باید در `App\View\Components\Icon::ICONS` موجود باشند (`calendar-check`/`layout-list` نداریم — به‌جایش sparkles/crown).

## ۶.۱۲ لایسنس اشتراکی — هم‌عمر با اشتراک (Task 89)

- **باگ واقعی**: مشتری با اشتراک «۱ ماهه» و ~۱۳ روز مانده، هنگام خرید پکیجِ همراه پیام گرفت «این پکیج را از قبل دارید — ۳۸ روز مانده». ریشه در `grantFreeAccess`: انضای لایسنس جدید = **انضای لایسنس قبلیِ فعال + free_months** — چون مشتری از قبل لایسنسِ طرح آغازینِ همان پکیج را داشت، لایسنسِ اشتراکی از انضای قبلی ادامه یافت و از انضای خود اشتراک جلو زد؛ و بعد از انقضای اشتراک هم لایسنس زنده می‌ماند (دسترسی پکیج بعد از اشتراک).
- **قاعدهٔ جدید**: لایسنسِ پکیجِ همراهِ اشتراک دقیقاً با اشتراک شروع/پایان می‌یابد. `PackageLicense.subscription_id` (مایگریشن 2026_11_18_100001) پیوند لایسنس به اشتراک صادرکننده است. فرمول cap در `SubscriptionService::subscriptionGrantExpiry(subscription, freeMonths)`:
  - اشتراک محدود → `min(شروع_اشتراک + free_months ماه، انضای اشتراک)`؛ free_months=۰ → انضای اشتراک (پکیجِ «نامحدودِ» طرح هم از اشتراک بیرون نمی‌زند).
  - اشتراک نامحدود (expires null) → free_months>۰: شروع+مدت؛ free_months=۰: null.
  - **لایسنسِ خریدِ مستقلِ پولی با انضای بیشتر از cap دست‌نخورده می‌ماند** (grantFreeAccess همان قبلی را برمی‌گرداند؛ اشتراک چیزی اضافه نمی‌کند). قبلی کوتاه‌تر → قبلی revoked و لایسنس اشتراکی تا cap صادر می‌شود.
- **نقاط صدور با `$subscription`**: `approve` (سرویس)، `RenewalService::activateReservedSubscription`، `ApiPackageController` (purchase رایگان + verify-license)، `Customers\Show::createPlanSubscription`. امضای `grantFreeAccess(customer, package, freeMonths, note, ?Subscription)` و `grantPackageAccess(..., ?Subscription)`.
- **همگام‌سازی**: `SubscriptionService::syncSubscriptionLicenses(subscription)` انضای لایسنس‌های `subscription_id=این` را با cap جدید ست می‌کند — صدا در ویرایش اشتراک و ±ماه پروندهٔ مشتری. `Subscription::deleting` hook → لایسنس‌های وابسته revoked (حذف اشتراک = بستن دسترسی، هر مسیر).
- **کالکسیون `subscriptions:sync-licenses`** (روزانه ۰۳:۱۵ + اجرای دستی بعد از deploy): ① اشتراک‌های فعال → sync (اصلاح دادهٔ خرابِ قدیمی مثل «۳۸ روز»)؛ ② لایسنس‌های active وابسته به اشتراک منقضی/غیرفعال → status=expired.
- **پیام گارد**: `RenewalService::licenseSourceLabel(license)` — لایسنس اشتراکی → «اشتراک «نام طرح»»؛ دیگر → `licensePlanLabel`. متن evaluate/pageNotice/modal: «شما این پکیج را با اشتراک «X» در اختیار دارید و اعتبار آن تا N روز…».
- ⚠️ **گاتچا ۷۷**: تستِ «قبلی فعال و بزرگ‌تر از اشتراک» شاخهٔ keep-existing را فعال می‌کند (لایسنس جدید صادر نمی‌شود) — برای تست سناریوی باگ، انضای قبلی را «کمتر از cap» بگذارید (مثلاً ۱۵ روز با اشتراک ۱ ماهه). ⚠️ **گاتچا ۷۸**: `Artisan::command(...)` در تست‌ها ClosureCommand می‌سازد؛ کالکسیون را با `$this->artisan('subscriptions:sync-licenses')->assertSuccessful()` اجرا کنید.

## ۷. گاتچاهای حیاتی (خلاصه تجربه — حتماً رعایت شود)

1. **Blade**: کلاس bare ممنوع (`Route::` → `\Illuminate\Support\Facades\Route::`)؛ `@php(...)` inline را با بلاک `@php @endphp` قاطی نکنید؛ interpolation `{{ }}` **داخل تگ کامپوننت** (`<x-icon ... {{ $x }} />`) تگ را غیرقابل‌کامپایل می‌کند → با `@if` شاخه‌بندی کنید.
2. **Livewire 3**: event `livewire:morphed` روی document **وجود ندارد** (فقط `Livewire.hook('morphed')`)؛ `wire:loading` بدون CSS خودتان در حالت اولیه مخفی نیست؛ id های SQLite AUTOINCREMENT بعد از rollback هم مصرف‌شده می‌مانند (در تست id را از DB بخوانید)؛ صفات فرم آرایه‌ای (`form[description]`) با wire:model خط‌نقطه‌ای (`form.description`) کار می‌کنند ولی فایل آپلودی باید null بماند نه [].
3. **tinker**: فایل تعاملی هنگ می‌کند → فقط `artisan tinker --execute="..."` با timeout.
4. **Carbon 3**: `diffInDays/Months` علامت‌دار است (آینده = مثبت)؛ جهت آرگومان‌ها را با abs تست کنید.
5. **curl**: `-L -X POST` متد را روی ریدایرکت نگه می‌دارد (405) → برای POST redirect-test از `--data` بدون `-X`.
6. **CSRF**: POST بانکی به `/payment/callback` بدون توکن می‌آید → در `bootstrap/app.php` با `validateCsrfTokens(except: ['payment/callback'])` مستثنا شده.
7. **سرویس مشترک**: `storage/logs/laravel.log` بین همه پروسه‌ها مشترک است — قبل از تست truncate کنید (`: > storage/logs/laravel.log`) و بعد چک کنید ۰ بایت است.
8. **PHP در این sandbox**: `/home/z/php-runtime/php` (استاتیک 8.4.13 با gd/sqlite3/zip...) — کامند `php` خالی موجود نیست.
9. **تست بدون رد гряз DB**: همیشه `DB::beginTransaction()` … `rollBack()` (در Livewire::test هم همین).
10. **route:cache** روی این اپ کار نمی‌کرد (closure route) — بعد از حذف closure `/` احتمالاً کار می‌کند ولی در dev نیازی نیست.
11. **agent-browser**: eval با $wire را در کوتیشن تکی بدهید (bash $wire را می‌خورد)؛ اسکرین‌شات full-page مودال‌های fixed را برش می‌زند → `scrollintoview` + viewport screenshot.
12. **rebuild فرانت**: بعد از هر تغییر `resources/js` یا `resources/css` → `bun run build` وگرنه `public/build` قدیمی سرو می‌شود.
13. **`$errors` همیشه باید share شود**: `AppServiceProvider::boot()` یک `View::share('errors', new ViewErrorBag)` پایه ست می‌کند. دلیل: Livewire در هر رندر `shareWithViews('errors', …)` می‌زند و اگر قبلاً چیزی share نشده باشد ('notfound')، پس از رندر آن را **unset** می‌کند → در رندرهای بعدی همان request «Undefined variable $errors» می‌شود (روی هاست‌هایی که middleware وب کامل اجرا نمی‌شود دیده شد). علاوه بر این، فایل‌های کلیدی (field/ckeditor/settings/packages-show) با الگوی `$errors ?? null` + `?->has` هم مقاوم شده‌اند.
14. **x-field کلید خطا**: کلیدهای اعتبارسنجی Livewire با پیشوند کامل ذخیره می‌شوند (`form.site_name`) ولی x-field فقط `for` ساده را می‌شناخت → حالا کاندیدها: `$error` صریح، `$for`، و `form.$for`.
15. **استقرار روی هاست اشتراکی (cPanel)**: اگر استایل‌ها نصفه/بدون padding لود شدند، CSS ساخته‌شده را چک کنید: docroot دامنه باید **روی پوشه `public`** باشد (نه ریشه پروژه) وگرنه `/build/assets/*` که URL مطلق است 404 می‌شود؛ بعد از تغییر فایل‌های ساخت، `php artisan view:clear` + هارد‌ریفرش (Ctrl+Shift+R) مرورگر.
16. **shetabit payment v7.0.0 + multipay v3.6.0 (ارتقای Task 77):**
    - **پلتفرم**: payment v7 نیازمند PHP ^8.4 و Laravel ^12|^13 است → روی هاست CLI composer باید با PHP 8.4 اجرا شود؛ درایورهای upstream سینتکس 8.4 دارند (`new X()->m()` بدون پرانتز) → PHP هاست < 8.4 = ParseError حین پرداخت.
    - **deploy هاست**: بعد از `git pull` حتماً: `composer update shetabit/payment shetabit/multipay` (یا `composer install` از lock جدید) + در Developer Settings کش config را rebuild کنید. vendor در git کامیت نمی‌شود → بدون composer روی host درایور نوین‌پی/toman/sep پیدا نمی‌شود؛ گارد `assertDriverExists` در PaymentService این حالت را به پیام واضح (نه fatal) تبدیل می‌کند.
    - **currency = enum در runtime**: درایورهای بانکی v3 از `$this->settings->currency->ratio()` (enum `Shetabit\Multipay\Constants\IranCurrency`) می‌خوانند؛ چون `config:cache` با var_export نمی‌تواند enum serialize کند، فایل config رشتهٔ R/T نگه می‌دارد و **AppServiceProvider::boot()** آن را به enum تبدیل می‌کند (T→TOMAN ضریب ۱۰؛ پول پروژه تومان است).
    - **override لوکال لاغر شد**: `packages/shetabit/multipay/src/` فقط Drivers/{Idpay,Payir,Walleta} (در v3.6.0 نیستند/حذف شده‌اند) — سه فیکس سازگاری: حذف redeclare پراپرتی‌های `$invoice/$settings` (والد typed است → redeclare = fatal)، `purchase(): string|int|null` مطابق abstract، بدون typehint constructor. **Samancached/SepRest هم purchase() return type گرفتند.**
    - `pay()` یک `RedirectionForm` برمی‌گرداند (متد `getPaymentUrl()` وجود ندارد)؛ کال‌بک `purchase($invoice, fn($driver, $trx))` — `$driver` آبجکت درایور است نه رشته؛ `verify()` = Receipt یا Exception (`PreviouslyVerifiedException` وضعیت 101 هم اکنون upstream است).
    - درایور `local`: verify() از `Request::input('transactionId')` می‌خواند → کال‌بک باید `?transactionId=` بفرستد؛ تنظیمات فرم شبیه‌ساز از `get_gateway_configs` (case «local»).
    - کلیدهای پیکربندی هر درگاه را با `$this->settings->x` داخل فایل درایور vendor چک کنید — پاسارگاد REST (baseUrl/userName/password/terminalCode) و نوین‌پی (merchantId) همگی در config و اسکیمای پنل هم‌راستا هستند؛ config سامان کلید `password` گرفت (v3.6.0 می‌خواند).

17. **`latestVersion()` رابطه است** — `$package->latestVersion()` خودِ HasOne را برمی‌گرداند (truthy!)؛ همیشه `->first()` صدا بزنید. باگ API verifyPayment همین بود (TypeError در createDownloadToken).
18. **رکورد pending یتیم**: اگر `createPayment` بعد از `PackagePurchase::create` شکست بخورد، رکورد pending می‌ماند → در purchase API حالا `$purchase->delete()` در catch.

19. **دو جدول لایسنس = تداخل شناسه**: `admin.licenses.show` (Livewire `Licenses\Show`) فقط `PackageLicense` می‌بیند — لینک‌دادن `TemplateLicense` به آن یعنی نمایش **لایسنس اشتباه** (id بین `package_licenses` و `template_licenses` مشترک است ولی دو جدول جدا!). لایسنس قالب فقط از طریق صفحهٔ لایسنس‌ها (`admin.licenses.index` با `?type=template&search=KEY`) مدیریت می‌شود — «نمای کامل فروشگاه» (`/admin/inventory`, Livewire `Inventory\Index`) همین قرارداد را رعایت می‌کند.
20. **کپچای خودمیزبان در E2E**: پاسخ با `en_num` نرمال‌سازی می‌شود (ارقام لاتین هم اوکی)؛ تلهٔ زمان ≥۲ ثانیه بین ساخت سؤال و پاسخ؛ هر `verify()` سؤال را مصرف و نو می‌سازد؛ تصویر سؤال در `/captcha/image` از سشن می‌آید — خواندن با curl باید با کوکی **`laravel-session`** (با خط تیره!) مرورگر انجام شود وگرنه سؤالِ سشن دیگری می‌بینید و پاسخ «نادرست» می‌شود؛ فرم ورود مدیر فیلد honeypot `website` دارد که باید خالی بماند.

21. **کامپوننت x-tabs — id تب بدون خط تیره**: محتوای هر تب با متغیرِ هم‌نامِ id خوانده می‌شود (`{{ ${$tab['id']} ?? '' }}`) → id مثل `license-key` یک متغیر PHP نامعتبر می‌سازد و پنل تب **خالی** رندر می‌شود؛ همیشه id بدون خط تیره بدهید (`license`, `general`, ... — Task 82 در developer.blade.php همین اشتباه بود).

22. **robots.txt پویاست**: فایل فیزیکی `public/robots.txt` حذف شد (فایل ثابت بر روت اولویت دارد) — نسخهٔ پویا از `SeoController::robots` بر اساس تنظیمات پنل سئو ساخته می‌شود؛ **هرگز فایل را دوباره نسازید**؛ sitemap.xml/llms.txt/llms-full.txt هم پویا هستند (کش ۳۰دقیقه‌ای `seo:sitemap`).

23. **سئوی مرکزی**: متاهای فروشگاه فقط از `App\Support\Seo::meta()` در لایوت `components/layouts/shop` می‌آیند — `#[Title]` استاتیک کامپوننت‌های Shop از این پس بی‌اثر است (لایوت نادیده‌اش می‌گیرد). صفحات جزئیات متا را از فیلدهای `meta_title/meta_description` رکورد (یا نام/توضیح خود رکورد) می‌سازند؛ JSON-LD اسکیمای سایت همیشه در head است و SoftwareApplication/Breadcrumb در صفحات جزئیات. به‌روزرسانی متا هنگام wire:navigate با اسکریپت انتهای body (`#seo-page-meta`) انجام می‌شود.

24. **گاتچای `status()` کلید لایسنس**: وقتی کلیدی تنظیم نشده باشد `public_key === null` (نه `''`) — مقایسه `$publicKey !== ''` درست نیست و TypeError می‌دهد (LicenseSigningKeyService::status — Task 82 فیکس شد با `! empty`).


---

- (۷۴) 🆕 Task 88 — در blade لایووایر، پراپرتی `#[Computed]` باید با `$this->xxx` خوانده شود (نه `$xxx`) وگرنه «Undefined variable» در رندر (الگوی پنل: `$this->packageOptions`).
- (۷۵) 🆕 Task 88 — انتقال مالکیت رکورد بین مشتری‌ها را تست کنید: هر اکشن پروندهٔ مشتری باید قبل از تغییر، تعلق رکورد به مشتریِ route را چک کند (`findOrFail` تنها کافی نیست — ID از سمت کلاینت می‌آید).
- (۷۶) 🆕 Task 88 — کپچای پرداخت «حداقل زمان» دارد (`sec_captcha_min_seconds` پیش‌فرض ۲ثانیه): در تست مرورگر، پر کردن سریعِ فرم + submit قبل از ۲ ثانیه → «پاسخ سؤال امنیتی نادرست است» و سؤال تازه می‌شود؛ بین fill و click منتظر بمانید.

## ۸. روش تست استاندارد (playbook)

```bash
PHP=/home/z/php-runtime/php
# لاگین curl:
rm -f /tmp/cj.txt
T=$(curl -s -c /tmp/cj.txt http://localhost:8000/login | grep -o 'name="_token" value="[^"]*"' | sed 's/.*value="//;s/"//')
curl -s -b /tmp/cj.txt -c /tmp/cj.txt -X POST http://localhost:8000/login -d "_token=$T&email=admin@panel.test&password=secret123" -o /dev/null
curl -s -b /tmp/cj.txt http://localhost:8000/admin/projects | grep ...

# منطق بدون کثیف‌کردن DB:
$PHP artisan tinker --execute="
\ Livewire\Livewire::test(\App\Livewire\Shop\PackageShow::class, ['slug' => 'modern-shop-theme'])
  ->set('updateCode', '1F61148198FD') ->call('buy') ->assertRedirect(...);
"   # برای DB-write ها داخل beginTransaction/rollBack بگذارید
```
مرورگر: `agent-browser open/snapshot -i/fill/click/eval` (سشن نام‌دار برای جداسازی: `--session x`).

---

## ۹. وضعیت فعلی و دیتای دمو

- همه ۱۳ بخش ادمین + فروشگاه + پرداخت + CKEditor + لودینگ **کامل و تست‌شده** (curl + Livewire::test + browser E2E)؛ `laravel.log` پاک.
- دیتای دمو (seed با `demo-seed.php`): ۳ پروژه، ۵ پکیج (۴ فعال؛ `modern-shop-theme` رایگان)، ۱۵ نسخه، ۸ پلن، ۸ مشتری، ۶ لایسنس، ۶ خرید، ۵ اشتراک، ۴ آپدیت، ۱۱ درگاه (غیرفعال).
- فایل‌های ZIP دموِ کوچک (README داخل هر zip) در `storage/app/private/packages/*.zip` موجودند تا مسیر دانلود کاملاً تست‌شودنی باشد؛ در محیط واقعی فایل‌های ZIP واقعی هر نسخه را از پنل ادمین آپلود کنید (فایل دقیقاً در `file_path` ثبت‌شده ذخیره می‌شود).

### محدودیت‌ها / پیشنهادهای ادامه کار
1. **تنظیم درگاه واقعی** لازم است تا خریدِ پرداختی وب/API کار کند (فعال‌سازی + merchantId در `/admin/settings/gateways`).
2. کلید لایسنس CKEditor (یا سوئیچ به 4.22.x) برای پروداکشن.
3. ایمیل‌ها `MAIL_MAILER=log` — برای ریست پسورد واقعی تنظیم شود.
4. `verify-license` فقط برای همان customer است؛ خرید repeat در API همیشه لایسنس جدید صادر می‌کند (تمدید فقط مسیر وب) — اگر API هم renewal بخواهد: `verifyPayment($trx, renew: true)` در ApiPackageController.
5. آپلود فایل نسخه/آپدیت به ۱۲MB محدود (config/livewire.php قابل تغییر).
6. صف/وب‌هوک بانکی (IPN) پیاده نشده — فقط بازگشت مرورگر + verify کشیده‌شده.
7. تست‌های خودکار PHPUnit برای جریان خرید اضافه نشده (تست‌ها دستی/Livewire::test در کارهای قبلی بوده).

---

## ۱۰. درخت کلیدی فایل‌ها

```
admin-panel/
├─ app/
│  ├─ Livewire/            Dashboard, Projects/, Updates/, Packages/(Index+Show+…), Licenses/,
│  │                       Purchases/, Customers/, Subscriptions/, Users/, Reports/, Logs/,
│  │                       Settings/, Gateways, Sms/, Categories/(Index 🆕), Products/(Index+Show 🆕),
│  │                       Comments/(Index 🆕), Discounts/(Index 🆕 کدتخفیف), Shop/(Home+PackageShow
│  │                       +ProductShow 🆕+CustomerLogin/Profile 🆕+PackagesIndex/ProductsIndex 🆕
│  │                       +CommentSection 🆕+ProductPaymentResult+PurchaseTrack+PaymentResult
│  │                       +Subscriptions*), Concerns/WithToasts
│  ├─ Http/Controllers/    Api/(ApiPackageController, ApiPaymentCallbackController, UpdateController,
│  │                       ApiPackageDownloadController), Front/(WebPaymentController, UpdateDownloadController,
│  │                       ProductDownloadController 🆕, PaymentForm/Return, UploadsServeController)
│  ├─ Services/            PaymentService (با createProductPayment/verifyProductPayment 🆕), LicenseService,
│  │                       PackageApiAuthService, ImageUploadService (+uploadThumbnailProduct 🆕),
│  │                       SubscriptionService, Sms/(SmsManager + Drivers/۵درایور + Contracts),
│  │                       Payments/(SamanCached + SepRest + WsdlCache)
│  ├─ Models/              (بخش ۳)
│  └─ View/Components/     Icon.php (رجیستری آیکون)
├─ bootstrap/              app.php (CSRF except) + helpers.php (setting(), normalize_mobile(), fa_num, money, verta_date, get_gateway_configs…)
├─ config/general.php      supported_gateways (۱۲ درگاه: saman + sep جدید)
├─ database/               migrations/ + database.sqlite (دمو) + demo-seed.php در ریشه پروژه
├─ packages/shetabit/      پکیج محلی پرداخت (source of truth — با composer نصب نمی‌شود دوباره)
├─ public/assets/ckeditor/ CKEditor 4.25.1-lts (self-hosted)
├─ public/images/          placeholder های پکیج
├─ resources/
│  ├─ css/app.css          Tailwind 4 + توکن‌ها + .rich-content + [wire:loading] + .livewire-progress
│  ├─ js/{app.js, livewire-config.js, ckeditor.js, loading.js}
│  └─ views/
│     ├─ components/       (UI + layouts/(app|guest|shop) + ckeditor)
│     ├─ livewire/         (صفحات پنل + shop/ + products/ 🆕 + categories/ 🆕 + comments/ 🆕)
│     ├─ auth/             (login/register/passwords — طراحی جدید)
│     └─ vendor/livewire/tailwind.blade.php   (صفحه‌بندی RTL)
├─ routes/                 web.php + api/v1.php
└─ AI-CONTEXT.md           (همین فایل)
```

**سابقه کامل کارها**: `/home/z/my-project/worklog.md` (در محیط توسعه‌ی sandbox) — هر تسک با ID + جزئیات + گاتچاها ثبت شده.

---

**گاتچای WSDL (۲۸)**: کشِ دیسک خود PHP (`/tmp/wsdl-*`) می‌تواند WSDLِ خراب قبلی را نگه دارد و حتی بعد از رفع فایل، `SoapFault: Unable to parse URL` بدهد → `rm /tmp/wsdl-*` و تکرار تست.
**گاتچای WSDL (۲۹)**: در بازنویسی ارجاعات WSDL فقط `xsd:import/wsdl:import` را لوکال کنید؛ `soap:address location` آدرس واقعی درگاه است و نباید عوض شود.

**گاتچای Task 23 (محصولات)**:
- (۳۰) ستون `category` متنی در جدول packages با رابطه هم‌نام تداخل دارد → رابطه حتماً `categoryModel()` نام‌گذاری شد (attribute همیشه بر relation اولویت دارد و رشته برمی‌گرداند).
- (۳۱) `final_price` در PackagePricingPlan accessor است (نه ستون) → در SQL‌های مرتب‌سازی/فیلتر قیمت باید `MIN(COALESCE(pp.discount_price, pp.price))` استفاده شود نه `pp.final_price`.
- (۳۲) مایگریشن `mimes:zip` روی محتوای تصادفی فیک fail می‌شود (content-sniffing) — در تست با فایل ZIP واقعی (امضای PK) تست کنید.
- (۳۳) ستون `payment.result.product/{purchase}` و توکن‌های دانلود محصول public هستند؛ URL صفحه نتیجه id ساده دارد (مثل packages) — پس از پرداخت فقط دارنده لینک دانلود می‌گیرد؛ اگر نیاز به محرمانگی بیشتر شد signed URL اضافه شود.
- (۳۴) ریدایرکت درایور local به `APP_URL` ساخته می‌شود — برای تست محلی `APP_URL=http://127.0.0.1:8000` باشد وگرنه پورت از URL می‌افتد (Connection refused).
- (۳۵) 🆕 دسته‌بندی درختی (Task 26): در سلکت والد فقط هم‌نوع مجاز است و نمی‌توان خود دسته/زیردرختش را والد گرفت (`Category::inSubtree`)؛ حذف دسته دارای زیردسته ممنوع. فیلتر فروشگاه والد شامل زیردسته‌هاست (`subtreeIds`). چون FK `parent_id` با `nullOnDelete` است، حذف والد یتیم‌ها را ریشه می‌کند (متد‌ها یتیم‌ها را ریشه فرض می‌کنند).
- (۳۶) 🆕 در `sms/logs.blade.php` و بقیه ویوهای Livewire، پراپرتی‌های `#[Computed]` باید با `$this->property` صدا زده شوند نه متغیر خام — با متغیر خام فقط وقتی لیست پر است «Undefined variable» می‌دهد.

*آخرین به‌روزرسانی: بعد از Task 26 (تب توضیحات/دیدگاه‌ها با شمارنده + دسته‌بندی درختی برای انتخاب دسته فروشگاه وردپرس + API درخت دسته‌ها + فیلتر لایسنس پروفایل + dedupe پکیج‌ها + رفع باگ لاگ پیامک + اسکرول منوی پنل روی آیتم فعال). جزئیات: README-TASK26-FA.md*

**گاتچای Task 34/35 (قالب‌ها + گزارش‌ها)**:
- (۳۷) 🆕 تداخل import/class در `app/Livewire/Tools/Backup.php` (Task 31): `use App\Models\Backup;` + `class Backup` در یک فایل = خطای مهلک → الگوی درست: `use App\Models\Backup as BackupModel;`.
- (۳۸) 🆕 فروش دوگانه قالب‌ها: هر قالب دو قیمت دارد — `price/discount` (خرید معمولی) و `exclusive_price/exclusive_discount` (خرید اختصاصی). پس از نخستین خرید اختصاصی موفق (`TemplatePurchase::markAsPaid`)، ستون `is_sold_exclusively` ست می‌شود و قالب از فهرست فروشگاه/صفحه اصلی/API حذف می‌شود (`where('is_sold_exclusively', false)`). فهرست API پکیج‌ها کد تخفیف ندارد → API قالب‌ها هم ندارد (عیناً همان محدودیت)؛ فروشگاه مهمان کد تخفیف دارد.
- (۳۹) 🆕 لایسنس قالب (`TemplateLicense`): بعد از `markAsPaid` با `TemplateLicense::issueFor($purchase)` idempotent صادر می‌شود (دائمی، expires_at=null). صفحه نتیجه پرداخت قالب کلید TMP- را نشان می‌دهد؛ تب «لایسنس‌ها» در Templates\Show و تب دوم صفحه لایسنس‌های پنل هم هست.
- (۴۰) 🆕 باگ «تصویر قالب تغییر نمی‌کند» — دو ریشه: (الف) بعد از ذخیره، `$thumbnailFile` از state پاک نمی‌شد و با input قدیمیِ `wire:ignore` در مودال تداخل داشت → حالا بعد از save پاک + `thumbNonce` در wire:key باعث رندر مجدد input می‌شود؛ (ب) `template_asset_url()` helper جدید: اگر فایل نه در public و نه در fallback بود، تصویر پیش‌فرض برمی‌گرداند (نه URL شکسته ۴۰۴)؛ برای فایل fallback کش‌بریک می‌گذارد.
- (۴۱) 🆕 نوار پیشرفت آپلود: کامپوننت `<x-upload-progress target="propertyName" label="…"/>` با رویدادهای window فایروال (upload-progress/finished/error از `detail.name`) — روی همه ورودی‌های فایل (قالب/پکیج/محصول/پشتیبان‌گیری/لوگوی درگاه) نصب شده. با wire:ignore تداخلی ندارد.
- (۴۲) 🆕 گزارش‌ها: تب «فروش» بازه‌محور شد — `period` (today/week/month/year/custom/all) + بازه شمسی دلخواه با helper `jalali_to_carbon()` (سال ۱۳۰۰..۱۵۰۰ = شمسی؛ وگرنه میلادی). ردیف‌های فروش از ۴ منبع یکپارچه می‌شوند (PackagePurchase/ProductPurchase/TemplatePurchase/SubscriptionOrder) و با LengthAwarePaginator دستی صفحه‌بندی می‌شوند (`resolveCurrentPage('salesPage')`). خروجی CSV با BOM UTF-8 برای اکسل.
- (۴۳) 🆕 badge کامپوننت حالا واریانت `violet` دارد؛ آیکون‌های `zoom-in`/`layout-template`/`palette` در Icon.php موجودند — قبل از استفاده از آیکون جدید حتماً به Icon.php اضافه شود وگرنه رندر خالی می‌شود.
- (۴۴) 🆕 دسته‌بندی‌های پیش‌فرض قالب‌ها هم در مایگریشن 2026_10_22_000005 و هم در `CategorySeeder::seedTemplates()` (idempotent با firstOrCreate بر type+slug).

*آخرین به‌روزرسانی: بعد از Task 35 (تکمیل قالب‌ها: دو قیمت/گالری/لایسنس/رفع باگ تصویر + داشبورد قالب‌محور + گزارش‌های بازه‌ای با تاریخ شمسی و CSV + نوار پیشرفت آپلود + دسته‌بندی‌های پیش‌فرض قالب). جزئیات: README-TASK35-FA.md*

**گاتچای Task 40 (امنیت + ربات‌گیر)**:
- (۴۵) 🆕 کپچا خودمیزبان است (`App\Services\CaptchaService`): سؤال ریاضی با پاسخ در سشن، مصرف یک‌بارمصرف (هر verify سؤال تازه می‌سازد)، تلهٔ زمان ۲ ثانیه (پاسخ سریع‌تر = ربات)، انقضای ۳۰ دقیقه. نصب روی: ورود/ثبت‌نام مدیر (CaptchaRule در LoginController/RegisterController)، لاگین مشتری و فرم دیدگاه (بررسی دستی + `$this->reset('captcha')`). هیچ سرویس خارجی در کار نیست (گوگل/hCaptcha روی اینترنت ایران ناپایدارند).
- (۴۶) 🆕 `<x-captcha name="captcha" />` فرم کلاسیک / `<x-captcha wireTarget="captcha" refreshWire="refreshCaptcha" />` فرم Livewire — کامپوننت باید متد عمومی `refreshCaptcha()` داشته باشد. از Task 70 تصویر PNG است (`captcha/image?v={version}`) نه متن؛ تصویر/کادر قابل کلیک = سؤال دیگر. `<x-honeypot name="website" wireTarget="website" />` فیلد مخفی ضدربات؛ سمت سرور: پر بودنش = رد بی‌سروصدا (کامپوننت Livewire باید پراپرتی `$website` داشته باشد).
- (۴۷) 🆕 همهٔ RateLimiterها (throttle مسیرها + قفل ورود مدیر/مشتری + سقف دیدگاه) روی استور **file** بایند شده‌اند (AppServiceProvider::register) — مستقل از جدول cache دیتابیس؛ روی هاست اشتراکی همیشه کار می‌کند. ورود مدیر: ۵ تلاش/۱۵دقیقه (پراپرتی‌های LoginController)؛ لاگین مشتری: ۸ کد اشتباه/۱۵دقیقه؛ دیدگاه: ۵/۱۰دقیقه؛ API v1: throttle 120/min؛ get-update عمومی: 30/min.
- (۴۸) 🆕 کلاس‌های CSS جدید در Blade فقط بعد از rebuild وارد public/build می‌شوند و CSS بیلدشده در ریپو کامیت می‌شود (هاست build ندارد) — قبل از استفاده از کلاس تازه، وجودش را در `public/build/assets/app-*.css` چک کنید یا از کلاس موجود استفاده کنید. نمونه: `bg-gradient-to-r` و `transition-[width]` در بیلد نبودند → نوار پیشرفت آپلود نامرئی بود؛ با `bg-gradient-to-l` (موجود در بیلد؛ در RTL جهت پر شدن از راست = مناسب) و `transition-all` جایگزین شد.
- (۴۹) 🆕 هدرهای امنیتی پایه (X-Frame-Options/nosniff/Referrer-Policy/Permissions-Policy/HSTS) روی همهٔ پاسخ‌ها از `bootstrap/app.php` → `App\Http\Middleware\SecurityHeaders`.
- اصلاح گاتچای (۴۱): رویدادهای واقعی Livewire 3 همان `livewire-upload-start/progress/finish/error` هستند (progress فقط `{progress}` دارد، بدون نام property) — توضیح قبلی دربارهٔ `detail.name` نادرست بود؛ کامپوننت upload-progress از Task 37 روی رویدادهای درست بازنویسی شده است.

*آخرین به‌روزرسانی: بعد از Task 40 (امنیت: کپچای خودمیزبان روی ورود مدیر/ثبت‌نام/لاگین مشتری/دیدگاه‌ها + هانی‌پات + قفل تلاش‌ها با RateLimiter روی استور file + throttle مسیرهای عمومی/API + هدرهای امنیتی + رفع نامرئی‌بودن نوار پیشرفت آپلود).*

**گاتچای Task 41 (امنیت و امکانات — همه‌چیز toggle از پنل)**:
- (۵۰) 🆕 همهٔ قابلیت‌های امنیت/امکانات از `/admin/settings/security` (`Livewire\Settings\Security`) با کلیدهای جدول settings (گروه‌های security/features) مدیریت می‌شوند؛ مرجع یکتای پیش‌فرض‌ها `App\Support\Features::DEFAULTS` است — کلید جدید را هم آنجا هم در فرم پنل اضافه کنید. پیش‌فرض‌ها طوری‌اند که بعد از pull هیچ رفتاری عوض نشود (لایه‌های امنیتی روشن، امکانات جدید خاموش).
- (۵۱) 🆕 2FA مدیر (`sec_2fa_enabled`): جریان در §۶.۷. ⚠️ چالش روی `/admin/two-factor` است (بیرون از گروه auth، بدون middleware) — مسیر را داخل گروه auth'd اضافه نکنید. ارسال ایمیل فقط با toggle `mail_use_settings` (تنظیمات ایمیل) یا SMTP سرور واقعی کار می‌کند؛ fallback نهایی: کد در laravel.log.
- (۵۲) 🆕 `sec_roles_enabled` (اجبار نقش admin) **پیش‌فرض خاموش** است چون کاربران قدیمی/demo بدون role هستند (role پیش‌فرض migration = operator!). اگر روشن کنید و دسترسی ببندید: همان کلید در جدول settings را صفر کنید.
- (۵۳) 🆕 حالت تعمیر (`CheckMaintenance` سراسری): استثناهای مسیر را با `$request->is([...])` مدیریت می‌کند — livewire/* حتماً آزاد بماند وگرنه سایت کاملاً می‌شکند؛ payment/* و api/* و get-update/* هم باز می‌مانند (تراکنش/کلاینت‌های مشتری نشکنند).
- (۵۴) 🆕 نوار اعلان: رنگ‌ها از ادمین می‌آیند → همیشه inline-style با regex `#hex` sanitize (کلاس Tailwind داینامیک معنا ندارد + gotcha 48)؛ href شبکه‌های اجتماعی فقط http(s)/mailto (ضد javascript:)؛ متن‌ها با {{ }} escape می‌شوند.

*آخرین به‌روزرسانی: بعد از Task 41 (پنل «امنیت و امکانات»: کلیدهای toggle برای همهٔ لایه‌های امنیتی Task 40 + ورود دومرحله‌ای مدیر 2FA با ایمیل/پیامک + اجبار نقش مدیر + حالت تعمیر با پیام دلخواه + نوار اعلان رنگی فروشگاه + صفحهٔ عمومی تغییرات /changelog + شخصی‌سازی نام سایت/فوتر/شبکه‌های اجتماعی + اعلان پیامکی فروش per-area + اتصال تنظیمات SMTP پنل به ارسال ایمیل).*

*آخرین به‌روزرسانی: بعد از Task 70 (کپچای تصویری — سؤال امنیتی PNG با نویز/چرخش از `CaptchaImageRenderer` + روت `/captcha/image` با no-store و cache-busting با `captcha.version` سشن؛ فونت Vazirmatn-Bold.ttf در resources/fonts؛ تست گارد «متن سؤال در HTML رندر نشود»).*

**گاتچای Task 71 (اسلایدر معرفی + کارت پکیج‌ها + pagination)**:
- (۵۵) 🆕 **اسلایدر معرفی صفحهٔ اصلی**: جدول `home_slides` (title/text/badge/image/link/link_text/is_active/sort_order — بدون FK) + مدل `HomeSlide` + رزولور `App\Support\Showcase::slides()` — قاعده: هر وقت اسلاید دستیِ فعالی هست فقط همان‌ها؛ وگرنه پیش‌فرض‌ها = بنر خودکار از ۶ پکیج فعالِ آخر (نشان = نام پروژه، لینک صفحهٔ پکیج) + بنر ویژهٔ InstaShop (تصویر کامیت‌شده `public/images/showcase/insta-shop.webp` + متن/لینک از کلیدهای `home_showcase_instashop_*`). بخش ویو: `home-sections/showcase.blade.php` — مکانیزم scroll-snap بومی (سوایپ لمسی رایگان) + Alpine فقط برای دات/فلش/پخش خودکار؛ **position sync با scrollIntoView و getBoundingClientRect** (نه محاسبهٔ scrollLeft — در RTL علامت scrollLeft بین مرورگرها متفاوت است). گیت: `home_showcase_enabled` + ترتیب `home_sort_showcase` (پیش‌فرض ۱۵ = بعد از هیرو).
- (۵۶) 🆕 **مدیریت اسلایدها** در تب «اسلایدر معرفی» پنل `/admin/settings/home`: برخلاف toggle/ترتیب بخش‌ها، CRUD اسلایدها **لحظه‌ای** ذخیره می‌شود (newSlide/editSlide/saveSlide/deleteSlide/toggleSlide/moveSlide) و toggle پیش‌فرض‌ها با «ذخیره تنظیمات» اعمال می‌شود. آپلود تصویر با `WithFileUploads` + `ImageUploadService::uploadShowcaseImage()` (uploads/home-slides/...). فرم اسلاید **فرم جداگانه نیست** (form تو در تو ممنوع) — فیلدها داخل فرم اصلی با دکمهٔ type=button و `wire:keydown.enter.prevent="saveSlide"` تا Enter کل تنظیمات را submit نکند.
- (۵۷) 🆕 **نشان پروژه روی کارت پکیج** (فقط صفحهٔ اصلی): partial مشترک `package-card` پارامتر اختیاری `$showProject` گرفت — `packages.blade.php` پاس می‌دهد؛ `Home::packages()` حالا `project:id,name` را eager-load می‌کند. `Project->name` فیلد نمایش است (نه title).
- (۵۸) pagination پکیج‌ها ۱۲→۲۴: `Packages\Index` (پنل) و `Shop\PackagesIndex` (فروشگاه) — inline `paginate(24)`.
- (۵۹) ⚠️ دو گودال تستی این تسک: (۱) `assertDontSee` روی کلمات مشترکِ بین بخش‌ها فال‌پوزیتیو می‌دهد — سربرگ بخش جدید را طوری نامگذاری کنید که با متن بخش‌های دیگر تلاقی نداشته باشد («معرفی» در aria-label هم به HTML می‌رود!) و برای ادعای «نبودن در یک بخش خاص»، substring همان section را جدا و بررسی کنید؛ (۲) افزودن بخش جدید به `SECTION_KEYS`/`SECTION_META`، تست‌های reorder پنل را که فرض «همسایگی ثابت» دارند می‌شکند — با اضافه‌شدن showcase در sort=15، هیرو دیگر همسایهٔ مستقیم آمار نیست.
- (۶۰) ⚠️ `#[Computed]` در فایلی که فقط از الگوی `getXxxProperty` استفاده می‌کرده، بدون `use Livewire\Attributes\Computed;` بی‌صدا نادیده گرفته می‌شود → `Property [$x] not found` در رندر — import را چک کنید.
- (۶۱) 🆕 **تنظیمات برنامه‌نویس** `/admin/settings/developer` (§۶.۸): نوشتن APP_ENV/APP_DEBUG در `.env` با `EnvEditor` (مسیر تزریق‌شدنی برای تست) + بخش مایگریشن‌های در انتظار (فقط وقتی pending وجود دارد) با دکمهٔ migrate+seed. ⚠️ پراپرتی محاسبه‌شدهٔ Livewire (`getXxxProperty`) درون یک درخواست کش می‌شود — اگر اکشنی آن را قبل از تغییر وضعیت بخواند، با `unset($this->xxx)` کش را بریزید وگرنه رندر بعدی مقدار کهنه نشان می‌دهد.
- (۶۲) ⚠️ کامپوننت `x-select` این پروژه گزینه‌ها را از prop `:options="['value' => 'label']"` می‌گیرد؛ `<option>` داخل slot بی‌صدا حذف می‌شود.
- (۶۳) 🆕 Task 73 — صفحات خطا: `resources/views/errors/modern.blade.php` لایوت مستقل RTL فارسی (بدون `@vite`/کامپوننت/کوئری — حتی وقتی اپ آسیب‌دیده رندر می‌شود)؛ فونت وزیرمتن از `public/fonts/` (کامیت شد — URL پایدار بدون هش بیلد)؛ دارک‌مود با `prefers-color-scheme`. صفحه‌های ۴۰۱/۴۰۲/۴۰۳/۴۰۴/۴۱۹/۴۲۹/۵۰۰/۵۰۳ همه از همان include می‌کنند؛ پیام `abort(403, '...')` از `$exception->getMessage()` می‌آید (با `?? ''` گارد شود — در بعضی مسیرها $exception ممکن است نباشد).
- (۶۴) 🆕 Task 73 — اسلایدر: پیلود `Shop\Home` دو آرایه دارد: `$ho` (فقط BOOL_KEYS) و `$hs` (همهٔ کلیدهای متنی DEFAULTS) — در ویو کلید بولی از `$ho` و متن از `$hs` بخوانید؛ خواندن کلید متنی از `$ho` → «Undefined array key» در رندر.
- (۶۵) 🆕 Task 73 — تست اکشن گوستِ Livewire: `Livewire::test(...)` با مهمان → mount گارد می‌شود → snapshot نال → `call()` می‌ترکد «Invalid Livewire snapshot structure» (گوتچ ۳). الگوی درست شبیه‌سازی «تب باز + سشن مرده»: `actingAs → $c = Livewire::test() → auth()->logout() → $c->call(...)` — و برای هر اکشن بعدی دوباره `actingAs` (logout برای کل context می‌ماند). چک‌باکس‌سِ Livewire در تست: `set('slide.new_tab', true)` کافی است.
- (۶۶) 🆕 Task 73 — تیرگی داینامیک (overlay ٪) در Tailwind 4 با کلاس کوتاه‌نویس ممکن نیست (کلاس داینامیک در بیلد نمی‌آید) → `style="background: rgba(9,9,11,{$p})"` inline.
- (۶۷) ⚠️ **Blade 13 گاتچای compilation:** اگر یک ویو هم `@php($x = ...)` داشته باشد (خط اول) و هم بلوک چندخطی `@php ... @endphp` **بعد از آن**، کامپایلر به‌جای خروجی درست `<?php($x = ...)` بدون `; ?>` می‌سازد و کل صفحه ParseError «unexpected token class» می‌دهد (ترتیب عکسش سالم است). راه‌حل: عبارت `@php(...)` را حذف/جابجا کنید (در security.blade.php خط اول که `@php($errBag...)` بلااستفاده بود حذف شد).
- (۶۸) ⚠️ `Http::fake()` دوم در یک تست، stub اول را نگه می‌دارد و جایگزین نمی‌کند (Laravel 13) — پاسخ‌های متوالی متفاوت را در دو تست جدا بدهید یا با callbackی بسته تصمیم بگیرید.
- (۶۹) ⚠️ تست جریان گارد IP در `Livewire::test`: درخواست update از RequestBroker می‌گذرد که `addHeaders()` هر بار `$serverVariables` را با فقط X-Livewire بازنویسی می‌کند → `withServerVariables(['REMOTE_ADDR'=>...])` به آن نمی‌رسد و IP همیشه 127.0.0.1 (خصوصی = همیشه مجاز) است. راه‌حل: سرویس گارد از کانتینر resolve می‌شود → در تست `$this->swap(IranIpGuard::class, anonymous-class)` با حکم دلخواه. همچنین کش `ipguard:*` بین تست‌ها نشتی دارد → `Cache::flush()` در setUp.
- (۷۰) 🆕 Task 87 — درایور آزمایشی local هنگام verify مقدار `transactionId` را از `Request::input` می‌خواند؛ در تست verifyPayment با local باید `request()->merge(['transactionId' => '...'])` بدهید وگرنه «تراکنش توسط خریدار لغو شده است.» می‌گیرید.
- (۷۱) 🆕 Task 87 — **متا JSON هرگز برای کوئری‌های کالکسیون/دیتابیس** استفاده نشود (`where('meta->x->y', true)` بین SQLite/MySQL ناسازگار است؛ json_unquote(JSON true) = 'true' رشته‌ای نه ۱) — برای وضعیت‌های قابل‌کوئری، ستون اختصاصی بسازید (الگوی مایگریشن reserved_* Task 87).
- (۷۲) 🆕 Task 87 — لایسنس/اشتراکِ «مبدا» هنگام فعال‌سازی رزرو ممکن است هنوز وضعیت active داشته باشد (کالکسیون دقیقاً سر مرز انقضا اجرا می‌شود) → چکِ «لایسنس/اشتراک فعالِ موجود» در RenewalService باید رکورد مبدا را استثنا کند (`reserved_source_license_id` / `meta.renewal.source_subscription_id`) وگرنه رزرو هرگز فعال نمی‌شود.
- (۷۳) 🆕 Task 87 — `diffInDays` در Carbon 3 شناور است؛ با «حالا +۵۰ روز» floor می‌شود ۴۹ — در پیام‌ها/تست‌ها روی «۵ روز مانده» و بازه‌ها شرط بگذارید نه عدد دقیق.

### 🆕 Task 103 — سرعت + دموی محصول + GA زیر <head>
- **کش تنظیمات**: `setting()` حالا کل جدول settings را یک‌جا زیر کلید کش `settings:all` (TTL ۶۰ دقیقه، درایور file) نگه می‌دارد + مموایز درخواستی (app instance `weblak.settings`). اعتبار سنجی/نگارش تنظیمات باید `settings_cache_flush()` صدا بزند — observer مدل Setting (saved/deleted) خودش این کار را می‌کند. `Cache::forget('setting:'.$key)` قدیمی دیگر بی‌اثر است.
- **درایورهای سرعت روی هاست**: .env.example حالا CACHE_STORE=file و SESSION_DRIVER=file دارد (database روی هاست اشتراکی کند بود). اگر .env هاست قدیمی است، این دو کلید را دستی به file تغییر دهید + `php artisan optimize`.
- **فیلد demo_url برای محصولات**: مثل قالب‌ها — مایگریشن + فرم مودال پنل + دو دکمهٔ پیش‌نمایش در تک‌صفحهٔ فروشگاه.
- **GA**: تگ بلافاصله بعد از `<head>` تزریق می‌شود (طبق راهنمای گوگل)، async.
- **ریدایرکت‌های سئو**: /templates، /products، /projects → مسیرهای /shop/...
