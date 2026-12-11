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
        // ترمیم خودکار حالتِ نیمه‌کارهٔ هاست — همان الگوی مایگریشن notifications
        Schema::dropIfExists('push_subscriptions');

        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // endpoint واقعی Web Push می‌تواند چند صد نویسه باشد (FCM/Mozilla autopush)
            // → TEXT بدون ایندکس؛ یکتایی با هش sha256 تضمین می‌شود:
            //   char(64) با utf8mb4 = ۲۵۶ بایت ≤ سقف کلید MySQL هاست (۱۰۰۰ بایت)
            //   (endpoint VARCHAR(500)->unique() روی هاست خطای 1071 می‌داد)
            $table->text('endpoint');
            $table->char('endpoint_hash', 64)->unique();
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
