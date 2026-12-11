<?php

namespace App\Console\Commands;

use App\Models\PackageLicense;
use App\Models\Subscription;
use App\Models\TemplateLicense;
use App\Support\AdminNotifier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Task 105 — بررسی روزانهٔ انقضای لایسنس‌ها و اشتراک‌ها + نوتیف مدیران
 *  - لایسنس‌های فعالِ پکیج/قالب که در ۷ روز آینده منقضی می‌شوند
 *  - اشتراک‌های فعال که در ۷ روز آینده منقضی می‌شوند
 * هر رکورد در هر روز فقط یک بار نوتیف می‌شود (کلید کش روزانه).
 *
 * اجرای دستی:  php artisan notifications:check-expiry
 * زمان‌بندی:   روزانه (routes/console.php)
 */
class CheckLicenseExpiry extends Command
{
    protected $signature = 'notifications:check-expiry {--days=7 : بازهٔ روزهای مانده تا انقضا}';

    protected $description = 'نوتیف مدیران برای لایسنس‌ها و اشتراک‌های نزدیک به انقضا (در هر روز فقط یک بار برای هر رکورد)';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $sent = 0;

        /* ---------------- لایسنس‌های پکیج ---------------- */
        PackageLicense::query()
            ->where('status', PackageLicense::STATUS_ACTIVE)
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [now(), now()->addDays($days)])
            ->with(['customer:id,name', 'package:id,name'])
            ->chunkById(200, function ($licenses) use (&$sent) {
                foreach ($licenses as $license) {
                    if ($this->alreadyNotified('pkg-lic', $license->id)) {
                        continue;
                    }

                    $left = (int) now()->startOfDay()->diffInDays($license->expires_at->startOfDay());
                    $left = abs($left);

                    AdminNotifier::simple('license_expiry', 'لایسنس پکیج نزدیک انقضا', sprintf(
                        'لایسنس پکیج «%s» برای %s تا %s روز دیگر منقضی می‌شود.',
                        $license->package?->name ?? '—',
                        $license->customer?->name ?? 'مشتری',
                        fa_num($left)
                    ), [
                        'license_id' => $license->id,
                        'expires_at' => $license->expires_at->format('Y-m-d'),
                        'customer' => $license->customer?->name ?? '—',
                    ], route('admin.licenses.index'));

                    $sent++;
                }
            });

        /* ---------------- لایسنس‌های قالب ---------------- */
        TemplateLicense::query()
            ->where('status', TemplateLicense::STATUS_ACTIVE)
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [now(), now()->addDays($days)])
            ->with(['customer:id,name', 'template:id,name'])
            ->chunkById(200, function ($licenses) use (&$sent) {
                foreach ($licenses as $license) {
                    if ($this->alreadyNotified('tpl-lic', $license->id)) {
                        continue;
                    }

                    $left = abs((int) now()->startOfDay()->diffInDays($license->expires_at->startOfDay()));

                    AdminNotifier::simple('license_expiry', 'لایسنس قالب نزدیک انقضا', sprintf(
                        'لایسنس قالب «%s» برای %s تا %s روز دیگر منقضی می‌شود.',
                        $license->template?->name ?? '—',
                        $license->customer?->name ?? 'مشتری',
                        fa_num($left)
                    ), [
                        'license_id' => $license->id,
                        'expires_at' => $license->expires_at->format('Y-m-d'),
                        'customer' => $license->customer?->name ?? '—',
                    ], route('admin.licenses.index'));

                    $sent++;
                }
            });

        /* ---------------- اشتراک‌های فعال ---------------- */
        Subscription::query()
            ->where('status', 'active')
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [now(), now()->addDays($days)])
            ->with(['customer:id,name', 'plan:id,name'])
            ->chunkById(200, function ($subscriptions) use (&$sent) {
                foreach ($subscriptions as $subscription) {
                    if ($this->alreadyNotified('sub', $subscription->id)) {
                        continue;
                    }

                    $left = abs((int) now()->startOfDay()->diffInDays($subscription->end_date->startOfDay()));

                    AdminNotifier::simple('license_expiry', 'اشتراک نزدیک انقضا', sprintf(
                        'اشتراک «%s» مشتری %s تا %s روز دیگر منقضی می‌شود.',
                        $subscription->plan?->name ?? 'طرح',
                        $subscription->customer?->name ?? '—',
                        fa_num($left)
                    ), [
                        'subscription_id' => $subscription->id,
                        'end_date' => $subscription->end_date->format('Y-m-d'),
                        'customer' => $subscription->customer?->name ?? '—',
                    ], route('admin.subscriptions.index'));

                    $sent++;
                }
            });

        $this->info("{$sent} نوتیف انقضا ارسال شد (بازهٔ {$days} روز).");

        return self::SUCCESS;
    }

    /** ضدتکرار: هر (نوع، رکورد، روز) فقط یک بار */
    private function alreadyNotified(string $prefix, int $id): bool
    {
        $key = 'notify-expiry:'.$prefix.':'.$id.':'.now()->format('Ymd');

        if (Cache::has($key)) {
            return true;
        }

        Cache::put($key, true, 86400);

        return false;
    }
}
