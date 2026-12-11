<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Task 105 — جدول استاندارد نوتیفیکیشن‌های لاراویل (کانال database)
 * هر رویداد مهم سیستم (خرید، پیام، انقضای لایسنس، ثبت‌نام و…) برای همهٔ
 * مدیرانِ فعال به‌صورت ردیف در این جدول ثبت می‌شود و زنگ‌نوتیف پنل می‌خواندش.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ترمیم خودکار حالتِ نیمه‌کارهٔ هاست (گاتچای ۹۶): اگر CREATE قبلاً موفق شده
        // ولی ALTER ایندکس به خطای «max key length» خورده باشد، جدول خالی روی هاست
        // باقی می‌ماند و رکورد migrations هم ثبت نشده → یک migrate ساده باید
        // بدون دخالت دستی، جدول را از نو بسازد.
        Schema::dropIfExists('notifications');

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            // به‌جای morphs() استاندارد (VARCHAR(255)) صریح نوشته می‌شود:
            // با utf8mb4 هر نویسه ۴ بایت است و ایندکس ترکیبی استاندارد
            // 255×4+8 = ۱۰۲۸ بایت می‌شود که از سقف کلید MySQL هاست (۱۰۰۰ بایت)
            // می‌گذرد → خطای 1071. مقدار کلاسیک ۱۹۱: 191×4+8 = ۷۷۲ بایت ✓
            $table->string('notifiable_type', 191);
            $table->unsignedBigInteger('notifiable_id');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            // ۷۷۲ بایت ≤ ۱۰۰۰ بایت (هاست) و ≤ ۳۰۷۲ بایت (MySQL/MariaDB مدرن)
            $table->index(['notifiable_type', 'notifiable_id'], 'notifications_notifiable_index');
            $table->index('read_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
