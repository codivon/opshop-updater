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
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index('read_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
