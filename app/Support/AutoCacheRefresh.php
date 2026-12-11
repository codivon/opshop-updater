<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;

/**
 * Task 105c — نوسازی خودکار کش‌های runtime بعد از هر deploy (بدون ترمینال!)
 *
 * کاربر به ترمینال هاست دسترسی ندارد؛ بعد از git pull، کانفیگ‌کشِ قبلی (اگر
 * وجود داشته باشد) کهنه می‌شود و مثلاً لیست سفید کش صفحهٔ کامل (config/fpc.php)
 * در دسترس نیست → همهٔ صفحات BYPASS و سایت کند می‌ماند. این کلاس اثر انگشت
 * فایل‌های config/routes/.env را در هر درخواست سبک بررسی می‌کند؛ با اولین
 * تغییر، کش کانفیگ از نو ساخته می‌شود.
 *
 * ملاحظات:
 *  - بررسی هر درخواست فقط چند stat + یک مقایسهٔ فایل است (سبک).
 *  - بازسازی با Artisan::call در همان درخواست انجام می‌شود؛ درخواستِ جاری
 *    با کانفیگ قدیمی کامل می‌شود و از درخواست بعدی کانفیگ تازه اعمال می‌شود.
 *  - route:cache روی این اپ ممکن نیست (مسیرهای closure در web.php) → فقط
 *    route:clear تا کش مسیر کهنه نماند.
 *  - در fail با تأخیر ۵ دقیقه‌ای تلاش مجدد می‌شود تا هر درخواست سنگین نشود.
 *  - در تست‌ها (runningUnitTests) کامل خاموش است.
 */
class AutoCacheRefresh
{
    private const STATE_FILE = 'auto-cache-refresh.json';

    /** بازسازی شکست‌خورده تا این زمان تلاش مجدد نمی‌شود */
    private const RETRY_DELAY_SECONDS = 300;

    public static function maybeRun(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        try {
            $fingerprint = self::fingerprint();
            $stateFile = storage_path('app/framework/'.self::STATE_FILE);
            $state = null;

            if (@is_file($stateFile)) {
                $state = json_decode((string) @file_get_contents($stateFile), true);
            }

            if (is_array($state)
                && ($state['fingerprint'] ?? null) === $fingerprint
                && ($state['fail_at'] ?? 0) < now()->timestamp) {
                return; // کد تغییر نکرده و کش‌ها تازه‌اند
            }

            // ---------- بازسازی ----------
            Artisan::call('config:cache');

            try {
                Artisan::call('view:cache');
            } catch (\Throwable) {
                // پیش‌کامپایل view اختیاری است — خطای تک‌فایل نباید مانع بقیه شود
            }

            try {
                Artisan::call('route:clear');
            } catch (\Throwable) {
            }

            settings_cache_flush();

            @file_put_contents(
                $stateFile,
                (string) json_encode(['fingerprint' => $fingerprint, 'at' => now()->timestamp]),
                LOCK_EX
            );
        } catch (\Throwable $e) {
            // هرگز درخواست نشکند؛ فقط با تأخیر تلاش مجدد
            try {
                @file_put_contents(
                    storage_path('app/framework/'.self::STATE_FILE),
                    (string) json_encode([
                        'fingerprint' => self::fingerprint(),
                        'fail_at' => now()->timestamp + self::RETRY_DELAY_SECONDS,
                        'error' => mb_substr($e->getMessage(), 0, 300),
                    ]),
                    LOCK_EX
                );
            } catch (\Throwable) {
            }
        }
    }

    /** اثر انگشت کد: mtime+size همهٔ فایل‌های config/routes + .env + composer.json */
    public static function fingerprint(): string
    {
        $paths = array_merge(
            glob(app()->configPath('/*.php')) ?: [],
            glob(base_path('routes/*.php')) ?: [],
            [
                base_path('.env'),
                base_path('composer.json'),
                base_path('bootstrap'.DIRECTORY_SEPARATOR.'app.php'),
            ],
        );

        sort($paths);

        $parts = [];

        foreach ($paths as $path) {
            if (@is_file($path)) {
                $parts[] = basename($path).':'.(@filemtime($path) ?: 0).':'.(@filesize($path) ?: 0);
            }
        }

        return md5(implode('|', $parts));
    }
}
