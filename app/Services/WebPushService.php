<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\WebPush;

/**
 * Task 105 — نوتیفیکیشن سیستمی (Web Push با VAPID)
 * نوتیف‌ها حتی وقتی پنل باز نیست، در نوتیفیکیشن دستگاه (ویندوز/اندروید/iOS)
 * ظاهر می‌شوند؛ کلیدهای VAPID در تنظیمات ذخیره می‌شوند.
 *
 * Task 105c — کاربر به ترمینال هاست دسترسی ندارد → کلیدهای VAPID دیگر نیازی به
 * دستور artisan ندارند: در نخستین استفاده (رندر لایوت پنل / broadcast) اگر کلید
 * نبود، یک‌بار به‌صورت خودکار ساخته و در جدول settings ذخیره می‌شود. دستور
 * notifications:vapid همچنان کار می‌کند (برای تعویض دستی کلیدها).
 *
 * نکتهٔ مقاوم‌سازی: اگر کتابخانهٔ web-push روی هاست نصب نشده باشد یا ساخت کلید
 * ناموفق بماند، نوتیف پنل کار می‌کند و push بی‌صدا رد می‌شود.
 */
class WebPushService
{
    public const TTL_SECONDS = 86400; // یک روز — تا نوتیفِ قدیمی زنده‌نگه‌داشته نشود

    public static function available(): bool
    {
        if (! class_exists(WebPush::class)) {
            return false;
        }

        return self::vapidPublicKey() !== '' && self::vapidPrivateKey() !== '';
    }

    public static function vapidPublicKey(): string
    {
        self::ensureVapidKeys();

        return trim((string) setting('push_vapid_public_key', env('VAPID_PUBLIC_KEY', '')));
    }

    public static function vapidPrivateKey(): string
    {
        self::ensureVapidKeys();

        return trim((string) setting('push_vapid_private_key', env('VAPID_PRIVATE_KEY', '')));
    }

    public static function vapidSubject(): string
    {
        return trim((string) setting('push_vapid_subject', env('VAPID_SUBJECT', 'mailto:admin@weblak.ir')));
    }

    /** ساخت جفت‌کلید VAPID جدید (دستور artisan notifications:vapid) */
    public static function generateKeys(): array
    {
        return VAPID::createVapidKeys(); // ['publicKey' => ..., 'privateKey' => ...]
    }

    /**
     * Task 105c — تضمین وجود کلیدهای VAPID بدون دستور ترمینال:
     * اگر تنظیمات خالی باشد یک‌بار جفت‌کلید ساخته و در settings ذخیره می‌شود.
     * Public key را برمی‌گرداند ('' یعنی کتابخانه نیست یا ساخت ناموفق ماند).
     * همیشه best-effort — هرگز جریان اصلی را نمی‌شکند.
     */
    public static function ensureVapidKeys(): string
    {
        try {
            $existing = trim((string) setting('push_vapid_public_key', ''));

            if ($existing !== '') {
                return $existing;
            }

            if (! class_exists(VAPID::class)) {
                return '';
            }

            // کلید env اگر تنظیم شده باشد، اولویت دارد و ساختِ خودکار لازم نیست
            if (trim((string) env('VAPID_PUBLIC_KEY', '')) !== ''
                && trim((string) env('VAPID_PRIVATE_KEY', '')) !== '') {
                return trim((string) env('VAPID_PUBLIC_KEY', ''));
            }

            // قفل فایلی: جلوگیری از ساخت هم‌زمان دوتایی روی درخواست‌های موازی
            $lock = Cache::store('file')->lock('vapid:auto-ensure', 15);

            if (! $lock->block(5)) {
                return ''; // پروسهٔ دیگر در حال ساخت است — درخواست بعدی پیدا می‌کند
            }

            try {
                $existing = trim((string) setting('push_vapid_public_key', ''));

                if ($existing !== '') {
                    return $existing;
                }

                $keys = self::generateKeys();

                Setting::set('push_vapid_public_key', $keys['publicKey'], 'string', 'seo');
                Setting::set('push_vapid_private_key', $keys['privateKey'], 'string', 'seo');

                settings_cache_flush();

                return $keys['publicKey'];
            } finally {
                $lock->release();
            }
        } catch (\Throwable $e) {
            Log::warning('VAPID auto-ensure failed', ['error' => $e->getMessage()]);

            return '';
        }
    }

    /**
     * ارسال payload به همهٔ اشتراک‌های ثبت‌شده — best-effort و سبک.
     * نوتیفِ ردیفیِ هر مدیر جداگانه است، ولی payload یکسانی برود؛ کافی است
     * چون همهٔ مدیران رویدادهای یکسانی می‌گیرند. اشتراک‌های منقضی (۴۱۰) پاک می‌شوند.
     */
    public static function broadcast(array $payload): void
    {
        try {
            if (! self::available()) {
                return;
            }

            $subscriptions = PushSubscription::query()
                ->with('user:id,name')
                ->limit(100)
                ->get();

            if ($subscriptions->isEmpty()) {
                return;
            }

            $auth = [
                'VAPID' => [
                    'subject' => self::vapidSubject(),
                    'publicKey' => self::vapidPublicKey(),
                    'privateKey' => self::vapidPrivateKey(),
                ],
            ];

            $webPush = new WebPush($auth);
            $webPush->setAutomaticSending(false);

            $json = json_encode($payload, JSON_UNESCAPED_UNICODE);

            foreach ($subscriptions as $sub) {
                $webPush->queueNotification(new Subscription([
                    'endpoint' => $sub->endpoint,
                    'keys' => ['p256dh' => $sub->p256dh, 'auth' => $sub->auth],
                ]), $json, ['TTL' => self::TTL_SECONDS]);
            }

            $expiredHashes = [];

            /** @var MessageSentReport $report */
            foreach ($webPush->flush() as $report) {
                // getReason() پیام وضعیت است («Push service responded with…»)
                // نه endpoint → endpoint واقعی از getEndpoint() می‌آید و
                // انقضا با isSubscriptionExpired() (۴۰۴/۴۱۰) تشخیص داده می‌شود.
                if (! $report->isSuccess() && $report->isSubscriptionExpired()) {
                    $expiredHashes[] = PushSubscription::hashEndpoint($report->getEndpoint());
                }
            }

            if ($expiredHashes !== []) {
                PushSubscription::query()->whereIn('endpoint_hash', $expiredHashes)->delete();
            }
        } catch (\Throwable $e) {
            Log::warning('Web push broadcast failed', ['error' => $e->getMessage()]);
        }
    }
}
