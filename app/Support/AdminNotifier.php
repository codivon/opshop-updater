<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\PanelNotification;
use App\Services\WebPushService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Task 105 — مخزن مرکزی اطلاع‌رسانی رویدادها به مدیران
 *
 * هر اتفاق مهم سیستم (خرید تأییدشده، خرید ناموفق، ثبت‌نام مشتری، پیام تماس،
 * تیکت جدید/پاسخ مشتری، فعال‌شدن اشتراک، نزدیکی انقضای لایسنس و…) با یک
 * فراخوانی ساده به همهٔ مدیرانِ فعال نوتیف می‌شود:
 *
 *   AdminNotifier::simple('purchase', 'خرید تأیید شد', '...', ['amount' => ...], $url);
 *
 * ۱) ردیف database notification برای هر مدیر (زنگ پنل + صفحهٔ /admin/notifications)
 * ۲) Web Push سیستمی (ویندوز/اندروید — حتی با تب بسته) — best-effort و بدون شکست‌اندازی جریان اصلی
 */
class AdminNotifier
{
    /** انواع رویداد — آیکون/رنگ/کلاس‌های آماده (کلاس‌ها ثابت‌اند تا Tailwind بسازدشان) */
    public const KINDS = [
        'purchase' => ['label' => 'خرید', 'icon' => 'receipt', 'color' => 'emerald', 'classes' => 'bg-emerald-100 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400'],
        'payment_failed' => ['label' => 'پرداخت ناموفق', 'icon' => 'alert-circle', 'color' => 'rose', 'classes' => 'bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400'],
        'customer' => ['label' => 'ثبت‌نام', 'icon' => 'user-plus', 'color' => 'violet', 'classes' => 'bg-violet-100 text-violet-600 dark:bg-violet-500/15 dark:text-violet-400'],
        'message' => ['label' => 'پیام', 'icon' => 'inbox', 'color' => 'sky', 'classes' => 'bg-sky-100 text-sky-600 dark:bg-sky-500/15 dark:text-sky-400'],
        'ticket' => ['label' => 'تیکت', 'icon' => 'message-circle', 'color' => 'amber', 'classes' => 'bg-amber-100 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400'],
        'subscription' => ['label' => 'اشتراک', 'icon' => 'crown', 'color' => 'amber', 'classes' => 'bg-amber-100 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400'],
        'license_expiry' => ['label' => 'انقضای لایسنس', 'icon' => 'key-round', 'color' => 'rose', 'classes' => 'bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400'],
    ];

    /** ارسال رویداد به همهٔ مدیران فعال */
    public static function simple(string $kind, string $title, string $body, array $meta = [], ?string $url = null): void
    {
        try {
            $admins = self::admins();

            if ($admins->isEmpty()) {
                return;
            }

            $payload = [
                'kind' => $kind,
                'title' => $title,
                'body' => $body,
                'url' => $url,
                'meta' => $meta,
                'at' => now()->timestamp,
            ];

            Notification::send($admins, new PanelNotification($payload));

            WebPushService::broadcast($payload);
        } catch (\Throwable $e) {
            // اطلاع‌رسانی هرگز نباید جریان اصلی (پرداخت/ثبت‌نام/…) را بشکند
            Log::warning('Admin notification failed', ['kind' => $kind, 'error' => $e->getMessage()]);
        }
    }

    /** مدیرانِ فعال — شناسه‌ها کش ۶۰ ثانیه‌ای؛ خود مدل‌ها برای ارسال تازه خوانده می‌شوند
     *  (مدل Eloquent در کش file نباید serialize شود — اجسام ناقص می‌سازد) */
    public static function admins()
    {
        $ids = Cache::remember('admin-notifier:admin-ids', 60, function () {
            return User::query()
                ->where('role', 'admin')
                ->where('status', 'active')
                ->pluck('id')
                ->all();
        });

        return User::query()->whereIn('id', $ids)->get(['id', 'name', 'email']);
    }
}
