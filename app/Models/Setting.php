<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
    ];

    // Task 103 — کش کل جدول تنظیمات در هلپر setting() ذخیره می‌شود؛
    // هر تغییر مدل باید کش را پاک کند تا تغییرات بلافاصله اعمال شوند.
    protected static function booted(): void
    {
        static::saved(fn () => settings_cache_flush());
        static::deleted(fn () => settings_cache_flush());
    }

    // کش کردن مقادیر برای دسترسی سریع‌تر (اختیاری اما پیشنهادی)
    public static function get($key, $default = null)
    {
        $setting = self::where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    public static function set($key, $value, $type = 'string', $group = 'general')
    {
        self::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'type' => $type, 'group' => $group]
        );
    }
}
