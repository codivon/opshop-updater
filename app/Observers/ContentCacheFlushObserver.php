<?php

namespace App\Observers;

use App\Support\ApiCache;
use App\Support\Fpc;
use Illuminate\Database\Eloquent\Model;

/**
 * Task 105 — باطل‌سازی کش‌های عمومی پس از تغییر محتوای فروشگاه
 * هر تغییر پکیج/محصول/قالب/دسته/اسلاید/طرح/چنج‌لاگ/درگاه/تنظیمات:
 *  ۱) کش صفحهٔ کامل (FPC) صفحات مهمان خالی می‌شود
 *  ۲) نسل کش API محتوا زیاد می‌شود (پاسخ‌های لیست/جزئیات منقضی)
 */
class ContentCacheFlushObserver
{
    public function saved(Model $model): void
    {
        $this->flush();
    }

    public function deleted(Model $model): void
    {
        $this->flush();
    }

    private function flush(): void
    {
        Fpc::flushAll();
        ApiCache::bumpContent();
    }
}
