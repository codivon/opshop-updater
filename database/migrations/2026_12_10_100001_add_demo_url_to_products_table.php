<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Task 103 — فیلد «آدرس دمو (پیش‌نمایش آنلاین)» برای محصولات (پروژه‌های قابل‌فروش):
 * وقتی پر شود، در تک‌صفحهٔ فروشگاه دو دکمهٔ «پیش‌نمایش آنلاین» نمایش داده می‌شود
 * (یکی لایهٔ شیشه‌ای روی تصویر شاخص و یکی دکمهٔ گرادیانی در ستون اطلاعات) — مثل تک‌صفحهٔ قالب.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('demo_url', 500)->nullable()->after('thumbnail');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('demo_url');
        });
    }
};
