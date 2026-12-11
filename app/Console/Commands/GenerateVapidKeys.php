<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\WebPushService;
use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

/**
 * Task 105 — ساخت/ذخیرهٔ جفت‌کلید VAPID برای Web Push سیستمی
 * کلیدها در جدول settings ذخیره می‌شوند (پنل → سئو → کارت نوتیفیکیشن، نشان داده می‌شود).
 */
class GenerateVapidKeys extends Command
{
    protected $signature = 'notifications:vapid {--show : فقط نمایش، بدون ذخیره}';

    protected $description = 'ساخت جفت‌کلید VAPID برای نوتیفیکیشن سیستمی (Web Push) و ذخیره در تنظیمات';

    public function handle(): int
    {
        if (! class_exists(VAPID::class)) {
            $this->error('کتابخانهٔ minishlink/web-push نصب نیست — composer install را روی هاست اجرا کنید.');

            return self::FAILURE;
        }

        $keys = WebPushService::generateKeys();

        if ($this->option('show')) {
            $this->line('Public Key : '.$keys['publicKey']);
            $this->line('Private Key: '.$keys['privateKey']);

            return self::SUCCESS;
        }

        Setting::set('push_vapid_public_key', $keys['publicKey'], 'string', 'seo');
        Setting::set('push_vapid_private_key', $keys['privateKey'], 'string', 'seo');

        settings_cache_flush();

        $this->info('کلیدهای VAPID ساخته و در تنظیمات ذخیره شدند.');
        $this->line('Public Key (برای فرانت): '.$keys['publicKey']);

        return self::SUCCESS;
    }
}
