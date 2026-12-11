<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Task 105 — نوتیفیکیشن عمومی پنل مدیریت (کانال database)
 * همهٔ رویدادهای سیستم با همین یک کلاس و payload یکسان ثبت می‌شوند؛
 * نوع رویداد در data.kind مشخص می‌شود (purchase / customer / message /
 * ticket / subscription / license_expiry / payment_failed).
 *
 * عمداً ShouldQueue نیست: روی هاست اشتراکی worker صف در حال اجرا نیست و
 * ثبت نوتیف فقط ۱–۳ ردیف insert است؛ همگام و بدون تکیه بر صف.
 */
class PanelNotification extends Notification
{
    use Queueable;

    public function __construct(public array $payload) {}

    /** کانال‌ها: فقط دیتابیس (زنگ‌نوتیف پنل) — ایمیل/پیامک جداگانه مدیریت می‌شود */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** ساختار یکسان برای Bell + صفحهٔ نوتیفیکیشن‌ها + Web Push سیستمی */
    public function toArray(object $notifiable): array
    {
        return $this->payload;
    }
}
