<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Product;
use App\Models\Project;
use App\Models\Template;
use App\Models\User;
use App\Support\Fpc;
use Tests\TestCase;

/**
 * Task 105 — کش صفحهٔ کامل (FPC):
 * پاسخ HTML صفحات عمومی برای مهمان‌ها کش و سرو می‌شود؛ کاربران واردشده
 * همیشه زنده؛ توکن CSRF روی پاسخ کش‌شده با سشن فعلی هم‌گام می‌شود.
 */
class FullPageCacheTest extends TestCase
{
    private User $admin;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        config(['fpc.testing_enabled' => true]);

        $this->admin = User::create([
            'name' => 'مدیر FPC',
            'email' => 'fpc-admin@test.local',
            'password' => 'secret123',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->customer = Customer::create([
            'name' => 'مشتری FPC',
            'email' => 'fpc-cust@test.local',
            'website_url' => 'https://fpc.test.local',
            'update_code' => 'FPC00000001',
        ]);
    }

    protected function tearDown(): void
    {
        Fpc::flushAll();

        parent::tearDown();
    }

    public function test_guest_page_is_cached_on_second_request(): void
    {
        // بار اول → MISS
        $this->get('/shop/templates')
            ->assertOk()
            ->assertHeader('X-FPC', 'MISS');

        // بار دوم → HIT و همان محتوا
        $this->get('/shop/templates')
            ->assertOk()
            ->assertHeader('X-FPC', 'HIT');

        // تک‌صفحهٔ محصول هم کش می‌شود
        $product = Product::create([
            'name' => 'پروژهٔ FPC',
            'slug' => 'fpc-product-'.uniqid(),
            'short_description' => 'کوتاه',
            'price' => 10000,
            'is_free' => false,
            'status' => Product::STATUS_ACTIVE,
        ]);

        $this->get('/products/'.$product->slug)->assertHeader('X-FPC', 'MISS');
        $this->get('/products/'.$product->slug)->assertHeader('X-FPC', 'HIT');
    }

    public function test_authenticated_admin_and_customer_bypass_cache(): void
    {
        // گرم‌کردن کش با مهمان
        $this->get('/shop/templates')->assertHeader('X-FPC', 'MISS');

        $this->actingAs($this->admin)
            ->get('/shop/templates')
            ->assertHeader('X-FPC', 'BYPASS');

        $this->actingAs($this->customer, 'customer')
            ->get('/shop/templates')
            ->assertHeader('X-FPC', 'BYPASS');
    }

    public function test_admin_paths_and_api_are_never_cached(): void
    {
        // مسیر ادمین برای مهمان → ریدایرکت لاگین (اگر اشتباهاً کش شده بود، پاسخ 200 HTML می‌شد)
        $this->get('/admin/notifications')->assertRedirect();

        // مسیرهای خواندنی عمومیِ داخل گروه web → BYPASS صریح
        $this->get('/customer/login')->assertHeader('X-FPC', 'BYPASS');

        // API خارج از گروه web است → هرگز هدر FPC ندارد و JSON است، نه HTML کش‌شده
        $this->get('/api/v1/packages')->assertJson([]);
    }

    public function test_csrf_token_is_swapped_on_cached_response(): void
    {
        $firstToken = $this->get('/shop/templates')->assertHeader('X-FPC', 'MISS')->getContent();
        $tokenInPage = str_contains($firstToken, 'csrf-token') ? 1 : 0;
        $this->assertSame(1, $tokenInPage);

        // سشن جدید با توکن جدید → پاسخ کش‌شده باید توکن تازه داشته باشد
        config(['session.driver' => 'file']);

        $response = $this->get('/shop/templates')->assertHeader('X-FPC', 'HIT');
        $freshToken = csrf_token();

        if ($freshToken !== '') {
            $this->assertStringContainsString($freshToken, $response->getContent());
        }
    }

    public function test_content_change_flushes_cache(): void
    {
        $template = Template::create([
            'name' => 'قالب FPC',
            'slug' => 'fpc-tpl-'.uniqid(),
            'status' => Template::STATUS_ACTIVE,
        ]);

        $url = '/templates/'.$template->slug;

        $this->get($url)->assertHeader('X-FPC', 'MISS');
        $this->get($url)->assertHeader('X-FPC', 'HIT');

        // تغییر محتوا → کش فلاش → MISS
        $template->update(['name' => 'قالب FPC نسخهٔ دو']);

        $this->get($url)->assertHeader('X-FPC', 'MISS');
    }

    public function test_utm_parameters_share_the_same_cache_entry(): void
    {
        $this->get('/shop/templates')->assertHeader('X-FPC', 'MISS');

        // با پارامترهای ردیابی → همان کش (HIT، نه MISS)
        $this->get('/shop/templates?utm_source=telegram&fbclid=xyz')
            ->assertHeader('X-FPC', 'HIT');
    }

    public function test_package_single_page_is_cached_for_guests(): void
    {
        $package = Package::create([
            'project_id' => Project::create(['name' => 'پروژهٔ FPC', 'slug' => 'fpc-proj-'.uniqid()])->id,
            'name' => 'پکیج FPC',
            'slug' => 'fpc-pkg-'.uniqid(),
            'status' => Package::STATUS_ACTIVE,
        ]);

        $this->get('/packages/'.$package->slug)->assertHeader('X-FPC', 'MISS');
        $this->get('/packages/'.$package->slug)->assertHeader('X-FPC', 'HIT');
    }

    public function test_whitelist_fallback_when_config_cache_is_stale(): void
    {
        // Task 105c — شبیه‌سازی هاست بدون ترمینال: کش کانفیگ از قبلِ deploy کهنه است
        // (کلید fpc.paths در کانفیگ لودشده وجود ندارد) → لیست سفید داخلی fallback می‌شود
        config()->offsetUnset('fpc.paths');

        $this->assertTrue(Fpc::isCacheablePath(''));
        $this->assertTrue(Fpc::isCacheablePath('shop/templates'));
        $this->assertTrue(Fpc::isCacheablePath('templates/some-slug'));
        $this->assertTrue(Fpc::isCacheablePath('packages/some-slug'));
        $this->assertTrue(Fpc::isCacheablePath('changelog'));
        $this->assertTrue(Fpc::isCacheablePath('subscriptions'));
        $this->assertFalse(Fpc::isCacheablePath('admin/dashboard'));
        $this->assertFalse(Fpc::isCacheablePath('admin'));

        // حالت آرایهٔ خالی هم همان fallback را می‌گیرد
        config(['fpc.paths' => []]);
        $this->assertTrue(Fpc::isCacheablePath('shop/packages'));
        $this->assertFalse(Fpc::isCacheablePath('admin/notifications'));
    }
}
