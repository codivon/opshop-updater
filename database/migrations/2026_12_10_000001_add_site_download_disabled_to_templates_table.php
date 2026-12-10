<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Task 102 — گزینهٔ «غیرفعال‌سازی دانلود از سایت» برای قالب‌ها:
 * وقتی تیک بخورد، فایل قالب از خودِ سایت فروشگاه (صفحهٔ قالب و صفحهٔ نتیجهٔ خرید)
 * قابل دانلود نیست — نصب فقط از طریق پروژهٔ قالب (با کد آپدیت در فروشگاه‌ساز) انجام می‌شود.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('templates', function (Blueprint $table) {
            $table->boolean('site_download_disabled')->default(false)->after('demo_url');
        });
    }

    public function down(): void
    {
        Schema::table('templates', function (Blueprint $table) {
            $table->dropColumn('site_download_disabled');
        });
    }
};
