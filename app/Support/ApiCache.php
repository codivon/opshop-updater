<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Task 105 — کش پاسخ‌های API با «شمارندهٔ نسل» (generation)
 *
 * چرا نسل؟ درایور کش file (هاست اشتراکی) تگ ندارد؛ برای باطل‌کردن گروهی،
 * به‌جای flush کل کش، فقط یک عدد صحیح را زیاد می‌کنیم و کلیدها شامل آن
 * عدد هستند → کلیدهای قدیمی به‌صورت طبیعی منقضی می‌شوند.
 *
 * دو سطح نسل:
 *  - content: هر تغییرِ پکیج/محصول/قالب/طرح/دسته/درگاه → همهٔ پاسخ‌های لیست/جزئیات باطل
 *  - customer:{id}: تغییر لایسنس/خرید/اشتراکِ یک مشتری → پاسخ‌های همان مشتری باطل
 */
class ApiCache
{
    public static function contentGen(): int
    {
        return (int) Cache::rememberForever('api:gen:content', fn () => 1);
    }

    public static function customerGen(int $customerId): int
    {
        return (int) Cache::get('api:gen:cust:'.$customerId, 1);
    }

    public static function bumpContent(): void
    {
        Cache::put('api:gen:content', self::contentGen() + 1);
    }

    public static function bumpCustomer(int $customerId): void
    {
        if ($customerId <= 0) {
            return;
        }

        Cache::put('api:gen:cust:'.$customerId, self::customerGen($customerId) + 1, 86400);
    }

    /**
     * remember با کلید نسل‌دار — یکسان برای همهٔ اندپوینت‌های خواندنی
     *
     * ⚠️ فاز ۲۸۲ — ریشه‌کنی باگ «Illuminate\Support\Collection» در لیست بازارِ فروشگاه:
     * پیلودِ برخی اندپوینت‌ها (packages-index / templates-index) روی کلید «data» یک
     * Collection داشت. کشِ سرور با serializable_classes=false (config/cache.php) ذخیره
     * و خوانده می‌شود؛ unserialize با allowed_classes=false هر شیء را به
     * __PHP_Incomplete_Class تبدیل می‌کند و json_encodeِ آن شیء خراب به‌جای لیستِ
     * پکیج‌ها خروجی {"__PHP_Incomplete_Class_Name":"Illuminate\\Support\\Collection"}
     * می‌ساخت → پروژهٔ خریدار «data» را آرایه‌ای تک‌مقداری می‌دید و کارتِ خیالی
     * «Illuminate\Support\Collection» رندر می‌شد.
     * راه‌حل: خروجیِ callback پیش از کش شدن با گردش JSON به «آرایهٔ خالص» نرمال
     * می‌شود تا هیچ شیءای (Collection/Model/Carbon) وارد کش نشود.
     */
    public static function remember(string $scope, int $customerId, array $query, int $ttl, \Closure $callback): mixed
    {
        $key = 'api:resp:'.$scope.':'.self::contentGen().':'.self::customerGen($customerId)
            .':'.md5($customerId.'|'.http_build_query($query));

        return Cache::remember($key, $ttl, function () use ($callback) {
            return self::toPlainArray($callback());
        });
    }

    /** تبدیل کامل پیلود به آرایه/اسکالر خالص (گردش JSON) — ضد __PHP_Incomplete_Class */
    private static function toPlainArray(mixed $payload): mixed
    {
        if ($payload === null || is_scalar($payload)) {
            return $payload;
        }

        $encoded = json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRESERVE_ZERO_FRACTION
        );

        // شکست json_encode (بسیار نادر) ⇒ همان مقدار خام برگردانده می‌شود تا
        // رفتار قبلی حفظ شود؛ گاردهای اندپوینت‌ها خودشان محافظت دارند.
        if ($encoded === false) {
            return $payload;
        }

        return json_decode($encoded, true);
    }
}
