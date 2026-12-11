<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Task 105 — کش صفحهٔ کامل (Full-Page Cache) صفحات عمومی فروشگاه برای مهمان‌ها
 *
 * هدف: TTFB صفحات عمومی به چند ده میلی‌ثانیه — پاسخ HTML رندرشده در فایل ذخیره و
 * در درخواست بعدی بدون اجرای route/Livewire سرو می‌شود.
 *
 * قواعد ایمنی:
 *  - فقط مهمان‌ها (هیچ گاردی لاگین نباشد) — محتوای شخصی‌سازی‌شده هرگز کش نمی‌شود
 *  - فقط GET و فقط مسیرهای عمومی فروشگاه (لیست سفید) و فقط پاسخ 200 HTML
 *  - توکن CSRF صفحهٔ کش‌شده با توکن سشن فعلی جایگزین می‌شود تا فرم‌ها هرگز 419 نگیرند
 *  - هر تغییر محتوا (observerها) کل کش را خالی می‌کند
 *  - در تست‌ها (phpunit) کش غیرفعال است تا نتایج مستقل بمانند
 */
class Fpc
{
    public const HEADER = 'X-FPC';

    /**
     * لیست سفید داخلی — fallback وقتی کش کانفیگِ هاست کهنه است و کلید fpc.paths
     * در دسترس نیست (هاست بدون ترمینال؛ تا بعد از git pull کش فوراً کار کند).
     * همیشه هم‌گام با config/fpc.php نگه داشته شود.
     */
    private const DEFAULT_PATHS = [
        '#^$#',                          // صفحهٔ اصلی
        '#^shop/packages$#',
        '#^shop/products$#',
        '#^shop/templates$#',
        '#^packages/[a-z0-9-]+$#',       // تک‌صفحهٔ پکیج
        '#^products/[a-z0-9-]+$#',       // تک‌صفحهٔ پروژه/محصول
        '#^templates/[a-z0-9-]+$#',      // تک‌صفحهٔ قالب
        '#^changelog$#',
        '#^subscriptions$#',             // صفحهٔ طرح‌های اشتراک
    ];

    public static function enabled(): bool
    {
        // در تست‌ها کش خاموش تا نتایج مستقل بمانند — مگر با قلاب صریح (FullPageCacheTest)
        if (app()->runningUnitTests()) {
            return (bool) config('fpc.testing_enabled', false);
        }

        // کلید تنظیم اگر ذخیره شده باشد حرف آخر را می‌زند («0» = خاموش)
        $value = setting('fpc_enabled');

        return $value === null ? (bool) config('fpc.enabled', true) : $value === '1';
    }

    /** آیا این مسیر در لیست سفید کش است؟ (regex از config/fpc.php — با fallback داخلی) */
    public static function isCacheablePath(string $path): bool
    {
        $path = trim($path, '/');

        // کش کانفیگ کهنه (بدون کلید fpc) → لیست سفید داخلی پیش‌فرض
        $patterns = config('fpc.paths');

        if (! is_array($patterns) || $patterns === []) {
            $patterns = self::DEFAULT_PATHS;
        }

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $path)) {
                return true;
            }
        }

        return false;
    }

    /** کلید نرمال‌شده: پارامترهای ردیاب حذف و مرتب می‌شوند تا variantهای بی‌مصرف ساخته نشود */
    public static function key(Request $request): string
    {
        $query = $request->query();
        unset($query['utm_source'], $query['utm_medium'], $query['utm_campaign'],
            $query['utm_content'], $query['utm_term'], $query['fbclid'], $query['gclid']);
        ksort($query);

        return md5(Str::lower(trim($request->path(), '/')).'|'.http_build_query($query));
    }

    public static function file(string $key): string
    {
        return storage_path('app/framework/fpc/'.$key.'.php');
    }

    /** خواندن کش — [html, csrfTokenAtWriteTime] یا null */
    public static function get(string $key): ?array
    {
        $file = self::file($key);

        if (! is_file($file)) {
            return null;
        }

        try {
            $meta = unserialize((string) file_get_contents($file), ['allowed_classes' => false]);

            if (! is_array($meta) || ! isset($meta['expires']) || $meta['expires'] < now()->timestamp) {
                @unlink($file);

                return null;
            }

            return [$meta['html'], $meta['csrf']];
        } catch (\Throwable) {
            @unlink($file);

            return null;
        }
    }

    /** ذخیرهٔ پاسخ + پاک‌سازی دوره‌ای فایل‌های منقضی */
    public static function put(string $key, string $html, string $csrfToken): void
    {
        $dir = storage_path('app/framework/fpc');

        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $payload = serialize([
            'html' => $html,
            'csrf' => $csrfToken,
            'expires' => now()->timestamp + self::ttl(),
        ]);

        @file_put_contents(self::file($key), $payload, LOCK_EX);

        // گارbage-collect سبک: در ~۲٪ از ذخیره‌سازی‌ها فایل‌های منقضی پاک می‌شوند
        if (random_int(1, 50) === 1) {
            self::gc($dir);
        }
    }

    public static function ttl(): int
    {
        return max(60, (int) setting('fpc_ttl', config('fpc.ttl', 600)));
    }

    public static function flushAll(): void
    {
        $dir = storage_path('app/framework/fpc');

        if (! is_dir($dir)) {
            return;
        }

        foreach (glob($dir.'/*.php') ?: [] as $file) {
            @unlink($file);
        }
    }

    private static function gc(string $dir): void
    {
        $now = now()->timestamp;

        foreach (glob($dir.'/*.php') ?: [] as $file) {
            try {
                $meta = unserialize((string) @file_get_contents($file), ['allowed_classes' => false]);
                if (is_array($meta) && ($meta['expires'] ?? 0) < $now) {
                    @unlink($file);
                }
            } catch (\Throwable) {
                @unlink($file);
            }
        }
    }
}
