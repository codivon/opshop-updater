<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Comment;
use App\Models\ContactMessage;
use App\Models\Customer;
use App\Models\Gateway;
use App\Models\HomeSlide;
use App\Models\Package;
use App\Models\PackageImage;
use App\Models\PackageLicense;
use App\Models\PackagePricingPlan;
use App\Models\PackagePurchase;
use App\Models\PackageVersion;
use App\Models\Product;
use App\Models\ProductPurchase;
use App\Models\ProductVersion;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\SubscriptionOrder;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanDuration;
use App\Models\Template;
use App\Models\TemplateImage;
use App\Models\TemplateLicense;
use App\Models\TemplatePurchase;
use App\Models\TemplateVersion;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\Update;
use App\Observers\AdminEventObserver;
use App\Observers\ContentCacheFlushObserver;
use App\Support\ApiCache;
use App\Support\Fpc;
use Illuminate\Cache\RateLimiter;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Shetabit\Multipay\Constants\IranCurrency;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // نام‌های مستعار کمکی — تا Str:: و Arr:: در Blade بدون namespace کامل کار کنند
        // (رفع خطای «Class "Str" not found» در ویوها)
        if (! class_exists('Str')) {
            class_alias(Str::class, 'Str');
        }
        if (! class_exists('Arr')) {
            class_alias(Arr::class, 'Arr');
        }

        // RateLimiter (throttle مسیرها + تلاش‌های ورود + سقف کامنت) روی استور «file»
        // — مستقل از جدول cache دیتابیس؛ روی هاست اشتراکی همیشه در دسترس است.
        $this->app->singleton(RateLimiter::class, function ($app) {
            return new RateLimiter($app['cache']->store('file'));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // محدودیت طول کلید ایندکس MySQL هاست (خطای 1071 — سقف ۱۰۰۰ بایت):
        // با utf8mb4 هر نویسه ۴ بایت است → VARCHAR(255) = ۱۰۲۰ بایت حتی برای
        // ایندکس تک‌ستونه از سقف می‌گذرد. مقدار کلاسیک ۱۹۱: تک‌ستون = ۷۶۴ بایت
        // و ترکیبی با BIGINT = ۷۷۲ بایت — امن روی هاست و MySQL/MariaDB مدرن.
        Schema::defaultStringLength(191);

        // shetabit/multipay v3: درایورهای بانکی مقدار currency را به‌صورت enum IranCurrency
        // می‌خوانند (settings->currency->ratio()). در فایل config رشتهٔ R/T نگه می‌داریم چون
        // «config:cache» با var_export نمی‌تواند enum را serialize کند — اینجا در زمان اجرا تبدیل می‌شود.
        foreach (config('payment.drivers', []) as $driverKey => $driverConfig) {
            $currency = is_array($driverConfig) ? ($driverConfig['currency'] ?? null) : null;

            if (is_string($currency)) {
                config([
                    "payment.drivers.{$driverKey}.currency" => strtoupper($currency) === 'R'
                        ? IranCurrency::RIAL
                        : IranCurrency::TOMAN,
                ]);
            }
        }

        // تضمین وجود متغیر errors در «همه» ویوها:
        // برخی محیط‌ها (رندر Livewire خارج از middleware وب، رندر CLI و…)
        // ممکن است ShareErrorsFromSession اجرا نشود و Livewire پس از هر رندر
        // مقدار قبلی را حذف کند → خطای «Undefined variable errors».
        // این سهمِ پایه (کیس خالی) همیشه ست می‌شود؛ در درخواست‌های وب عادی،
        // middleware آن را با کیس واقعی بازنویسی می‌کند.
        View::share('errors', new ViewErrorBag);

        // Morph map — ستون‌های *_type در DB کوتاه و پایدار می‌مانند
        // (دیدگاه‌های چندریختی: محصول/پکیج/قالب).
        Relation::morphMap([
            Comment::TYPE_PRODUCT => Product::class,
            Comment::TYPE_PACKAGE => Package::class,
            Comment::TYPE_TEMPLATE => Template::class,
        ]);

        /* ==================================================================
         * Task 105 — سیستم نوتیفیکیشن مدیران + کش صفحهٔ کامل + کش API
         * ================================================================== */
        try {
            // ۱) رویدادهای سیستم → نوتیف همهٔ مدیران (خرید/ثبت‌نام/پیام/تیکت/اشتراک)
            PackagePurchase::observe(AdminEventObserver::class);
            ProductPurchase::observe(AdminEventObserver::class);
            TemplatePurchase::observe(AdminEventObserver::class);
            SubscriptionOrder::observe(AdminEventObserver::class);
            Subscription::observe(AdminEventObserver::class);
            Customer::observe(AdminEventObserver::class);
            ContactMessage::observe(AdminEventObserver::class);
            Ticket::observe(AdminEventObserver::class);
            TicketReply::observe(AdminEventObserver::class);

            // ۲) تغییر محتوای فروشگاه → خالی‌کردن کش صفحهٔ کامل + نسل کش API
            $flushable = [
                Package::class, PackageVersion::class, PackageImage::class,
                PackagePricingPlan::class, Product::class, ProductVersion::class,
                Template::class, TemplateVersion::class, TemplateImage::class,
                Category::class, HomeSlide::class,
                SubscriptionPlan::class, SubscriptionPlanDuration::class,
                Update::class, Comment::class, Gateway::class,
            ];
            foreach ($flushable as $modelClass) {
                $modelClass::observe(ContentCacheFlushObserver::class);
            }

            // ۳) تغییر تنظیمات (هدر/فوتر/لوگو/GA/…) → کش صفحهٔ کامل هم خالی شود
            Setting::saved(fn () => Fpc::flushAll());
            Setting::deleted(fn () => Fpc::flushAll());

            // ۴) تغییر لایسنس‌ها → نسل کش API همان مشتری باطل شود (لیست/جزئیات ۶۰ ثانیه‌ای
            //    بلافاصله درست شود؛ مهم برای جریان خرید → نصب در همان لحظه)
            PackageLicense::saved(fn ($l) => ApiCache::bumpCustomer((int) $l->customer_id));
            PackageLicense::deleted(fn ($l) => ApiCache::bumpCustomer((int) $l->customer_id));
            TemplateLicense::saved(fn ($l) => ApiCache::bumpCustomer((int) $l->customer_id));
            TemplateLicense::deleted(fn ($l) => ApiCache::bumpCustomer((int) $l->customer_id));
        } catch (\Throwable) {
            // جدول‌ها آماده نیستند (نصب تازه/تست‌های مایگریشن) — نادیده
        }

        // اتصال تنظیمات SMTP پنل به پیکربندی ایمیل در زمان اجرا:
        // فقط وقتی مدیر «استفاده از تنظیمات ایمیل پنل» را روشن کرده و هاست پر باشد.
        // (پیش‌نیاز ارسال ایمیل‌های سیستمی مثل کد ورود دومرحله‌ای روی هاست اشتراکی)
        try {
            if (filter_var(setting('mail_use_settings', '0'), FILTER_VALIDATE_BOOLEAN)
                && trim((string) setting('mail_host', '')) !== '') {
                config([
                    'mail.default' => 'smtp',
                    'mail.mailers.smtp.host' => setting('mail_host'),
                    'mail.mailers.smtp.port' => (int) setting('mail_port', '587'),
                    'mail.mailers.smtp.username' => setting('mail_username'),
                    'mail.mailers.smtp.password' => setting('mail_password'),
                    'mail.from.address' => setting('mail_from_address', config('mail.from.address')),
                    'mail.from.name' => setting('mail_from_name', config('mail.from.name')),
                ]);
            }
        } catch (\Throwable) {
            // جدول settings آماده نیست (نصب تازه/تست) → پیکربندی پیش‌فرض بماند
        }
    }
}
