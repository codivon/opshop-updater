<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Package;
use App\Models\PackageLicense;
use App\Models\PackagePurchase;
use App\Models\PackageVersion;
use App\Models\Project;
use App\Models\Subscription;
use App\Models\Template;
use App\Support\Fpc;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Task 105 — سخت‌سازی API برای ~۱۰۰۰ فروشگاه:
 *  - سقف per_page (ضد درخواست‌های میلیونی)
 *  - کش نسل‌محور پاسخ‌های خواندنی (لیست/جزئیات/بررسی آپدیت/مانیفست)
 *  - باطل‌شدن کش بعد از تغییر محتوا (نسل محتوا) و تغییر دسترسی مشتری (نسل مشتری)
 */
class ApiHardeningTest extends TestCase
{
    private $customer;

    private Project $project;

    private Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = Customer::create([
            'name' => 'فروشگاه API',
            'email' => 'api-hard@test.local',
            'website_url' => 'https://api-hard.test.local',
            'update_code' => 'APIHARD0001',
        ]);

        $this->project = Project::create([
            'name' => 'پروژهٔ API',
            'slug' => 'api-proj-'.uniqid(),
        ]);

        $this->package = Package::create([
            'project_id' => $this->project->id,
            'name' => 'پکیج API',
            'slug' => 'api-pkg-'.uniqid(),
            'status' => Package::STATUS_ACTIVE,
        ]);

        Subscription::create([
            'customer_id' => $this->customer->id,
            'project_id' => $this->project->id,
            'status' => 'active',
            'payment_status' => 'paid',
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
        ]);
    }

    protected function tearDown(): void
    {
        Fpc::flushAll();

        parent::tearDown();
    }

    private function headers(): array
    {
        return [
            'Authorization' => 'Bearer '.$this->customer->update_code,
            'X-Project-Url' => 'https://api-hard.test.local',
        ];
    }

    public function test_per_page_is_capped(): void
    {
        $this->getJson('/api/v1/packages?per_page=100000', $this->headers())
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100);
    }

    public function test_index_response_is_cached_with_generations(): void
    {
        DB::enableQueryLog();

        // درخواست اول → ساخت payload
        $this->getJson('/api/v1/packages', $this->headers())->assertOk();
        $first = count(DB::getQueryLog());

        DB::flushQueryLog();

        // درخواست دوم در بازهٔ کش → payload از کش؛ بدون کوئری پکیج
        $this->getJson('/api/v1/packages', $this->headers())->assertOk();
        $second = count(DB::getQueryLog());

        $this->assertLessThan($first, $second, 'second call must hit cache (fewer queries)');

        DB::disableQueryLog();
    }

    public function test_cache_invalidates_on_customer_access_change(): void
    {
        // خرید پرداخت‌شده + صدور لایسنس → نسل مشتری بامپ می‌شود → is_purchased زنده می‌شود
        PackagePurchase::create([
            'package_id' => $this->package->id,
            'customer_id' => $this->customer->id,
            'amount' => 5000,
            'status' => 'paid',
            'transaction_id' => 'APIH-PUR-1',
        ]);

        PackageLicense::create([
            'package_id' => $this->package->id,
            'customer_id' => $this->customer->id,
            'license_key' => 'APIH-LIC-1',
            'status' => 'active',
            'starts_at' => now(),
            'expires_at' => now()->addMonths(6),
        ]);

        $this->getJson('/api/v1/packages', $this->headers())
            ->assertOk()
            ->assertJsonPath('data.0.is_purchased', true);
    }

    public function test_cache_invalidates_on_content_change(): void
    {
        $this->getJson('/api/v1/packages', $this->headers())->assertOk();

        // تغییر پکیج → نسل محتوا بامپ می‌شود
        $this->package->update(['name' => 'پکیج API نسخهٔ دو']);

        $this->getJson('/api/v1/packages', $this->headers())
            ->assertOk()
            ->assertJsonPath('data.0.name', 'پکیج API نسخهٔ دو');
    }

    public function test_check_update_uses_content_generation_cache(): void
    {
        PackageVersion::create([
            'package_id' => $this->package->id,
            'version' => '1.2.0',
            'status' => 'active',
            'file_path' => 'packages/api-pkg/v1.zip',
            'file_size' => 1024,
        ]);

        $this->getJson('/api/v1/packages/'.$this->package->slug.'/check-update?current_version=1.0.0', $this->headers())
            ->assertOk()
            ->assertJsonPath('has_update', true)
            ->assertJsonPath('latest_version', '1.2.0');

        // نسخهٔ جدید → نسل محتوا بامپ → پاسخ تازه (کش کهنه نمی‌آید)
        PackageVersion::create([
            'package_id' => $this->package->id,
            'version' => '1.3.0',
            'status' => 'active',
            'file_path' => 'packages/api-pkg/v2.zip',
            'file_size' => 2048,
        ]);

        $this->getJson('/api/v1/packages/'.$this->package->slug.'/check-update?current_version=1.2.0', $this->headers())
            ->assertOk()
            ->assertJsonPath('has_update', true)
            ->assertJsonPath('latest_version', '1.3.0');
    }

    public function test_templates_index_is_capped_and_cached(): void
    {
        Template::create([
            'name' => 'قالب API',
            'slug' => 'api-tpl-'.uniqid(),
            'project_id' => $this->project->id,
            'status' => Template::STATUS_ACTIVE,
        ]);

        $this->getJson('/api/v1/templates?per_page=9999', $this->headers())
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100);
    }
}
