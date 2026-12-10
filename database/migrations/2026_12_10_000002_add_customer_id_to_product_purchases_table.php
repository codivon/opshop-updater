<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Task 102 — خرید پروژه (محصول) به مشتری وصل می‌شود:
 * خرید از صفحهٔ پروژه فقط با ثبت‌نام/لاگین مشتری انجام می‌شود و پس از خرید
 * پروژه در پنل مشتری (بخش «پروژه‌های من») با امکان دانلود نمایش داده می‌شود.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_purchases', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('product_id')
                ->constrained('customers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('product_purchases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
        });
    }
};
