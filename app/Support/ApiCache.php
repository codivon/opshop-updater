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

    /** remember با کلید نسل‌دار — یکسان برای همهٔ اندپوینت‌های خواندنی */
    public static function remember(string $scope, int $customerId, array $query, int $ttl, \Closure $callback): mixed
    {
        $key = 'api:resp:'.$scope.':'.self::contentGen().':'.self::customerGen($customerId)
            .':'.md5($customerId.'|'.http_build_query($query));

        return Cache::remember($key, $ttl, $callback);
    }
}
