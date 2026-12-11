<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Task 105 — اشتراک Web Push یک مدیر (نوتیفیکیشن سیستمی دستگاه)
 */
class PushSubscription extends Model
{
    protected $fillable = [
        'user_id',
        'endpoint',
        'endpoint_hash',
        'p256dh',
        'auth',
        'user_agent',
    ];

    protected static function booted(): void
    {
        // هش sha256 هر endpoint به‌صورت خودکار هنگام ذخیره پر می‌شود؛
        // ایندکس unique کوتاه (char(64) = ۲۵۶ بایت با utf8mb4) برای
        // محدودیت طول کلید MySQL هاست — خود endpoint فقط TEXT است.
        static::saving(function (self $subscription) {
            $subscription->endpoint_hash = self::hashEndpoint((string) $subscription->endpoint);
        });
    }

    /** هش پایدار endpoint برای lookup/یکتایی بدون ایندکس طولانی */
    public static function hashEndpoint(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
