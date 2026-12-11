<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Task 105 — اشتراک‌های Web Push نوتیفیکیشن سیستمی
 * هر مدیر می‌تواند در مرورگر/گوشی خود «نوتیفیکیشن سیستمی» را فعال کند؛
 * endpoint (یکتا) + کلیدهای رمز p256dh/auth برای ارسال Web Push (VAPID).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('endpoint', 500)->unique();
            $table->text('p256dh');
            $table->text('auth');
            $table->string('user_agent', 300)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');
    }
};
