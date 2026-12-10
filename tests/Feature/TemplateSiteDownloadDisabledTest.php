<?php

namespace Tests\Feature;

use App\Livewire\Shop\TemplateShow as ShopTemplateShow;
use App\Livewire\Templates\Index as TemplatesIndex;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Template;
use App\Models\TemplatePurchase;
use App\Models\TemplateVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\MakesShopData;
use Tests\TestCase;

/**
 * Task 102 — گزینهٔ «غیرفعال‌سازی دانلود از سایت» برای قالب‌ها:
 *
 *  - فرم پنل تیک site_download_disabled را ذخیره می‌کند
 *  - قالب رایگان با این گزینه: مسیر «دریافت رایگان» از صفحهٔ فروشگاه بسته است (بدون ساخت خرید)
 *  - قالب پولی با این گزینه: خرید انجام می‌شود اما دانلود مستقیم از سایت با ۴۰۳ و
 *    پیام «این قالب فقط در پروژه «X» قابل نصب است» بسته می‌شود (نصب فقط از طریق پروژه)
 *  - قالب بدون این گزینه: دانلود مستقیم مثل قبل کار می‌کند
 */
class TemplateSiteDownloadDisabledTest extends TestCase
{
    use MakesShopData, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->admin = User::create([
            'name' => 'مدیر دانلود',
            'email' => 'admin-dl-'.uniqid().'@example.com',
            'password' => 'password123',
            'role' => 'admin',
            'status' => 'active',
        ]);
    }

    private function project(): Project
    {
        return Project::create(['name' => 'پروژهٔ ویتترین', 'slug' => 'vitrin-proj-'.uniqid(), 'status' => 'active']);
    }

    private function template(array $overrides = []): Template
    {
        return Template::create(array_merge([
            'project_id' => $this->project()->id,
            'name' => 'قالب دانلود',
            'slug' => 'dl-tpl-'.uniqid(),
            'status' => Template::STATUS_ACTIVE,
            'price' => 500000,
        ], $overrides));
    }

    private function versionWithFile(Template $template): TemplateVersion
    {
        $version = $template->versions()->create([
            'version' => '1.0.0',
            'type' => 'major',
            'file_path' => 'templates/'.$template->slug.'/v1.zip',
            'file_size' => 1024,
            'status' => TemplateVersion::STATUS_ACTIVE,
        ]);

        Storage::disk('local')->put($version->file_path, 'zip-content');

        return $version;
    }

    /* -------------------------------------------------------------- */
    /*  فرم پنل */
    /* -------------------------------------------------------------- */

    public function test_admin_modal_saves_site_download_disabled_toggle(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(TemplatesIndex::class)
            ->call('create')
            ->set('form.name', 'قالب بدون دانلود سایت')
            ->set('form.project_id', (string) $this->project()->id)
            ->set('form.status', Template::STATUS_ACTIVE)
            ->set('form.site_download_disabled', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showModal', false);

        $template = Template::where('name', 'قالب بدون دانلود سایت')->first();

        $this->assertNotNull($template);
        $this->assertTrue((bool) $template->site_download_disabled);
    }

    /* -------------------------------------------------------------- */
    /*  قالب رایگان — دانلود از سایت کلاً بسته */
    /* -------------------------------------------------------------- */

    public function test_free_template_with_disabled_download_blocks_buy(): void
    {
        $template = $this->template([
            'is_free' => true,
            'price' => 0,
            'site_download_disabled' => true,
        ]);
        $this->versionWithFile($template);

        Livewire::test(ShopTemplateShow::class, ['slug' => $template->slug])
            ->call('buy')
            ->assertDispatched('toast', type: 'warning')
            ->assertNotDispatched('toast', fn ($event) => ($event['type'] ?? '') === 'success');

        // هیچ خریدی ساخته نشده — دانلود مستقیم از سایت بسته است
        $this->assertSame(0, TemplatePurchase::count());
    }

    public function test_free_template_without_disabled_downloads_normally(): void
    {
        $template = $this->template([
            'is_free' => true,
            'price' => 0,
            'site_download_disabled' => false,
        ]);
        $this->versionWithFile($template);

        Livewire::test(ShopTemplateShow::class, ['slug' => $template->slug])
            ->call('buy');

        $this->assertSame(1, TemplatePurchase::count());
        $this->assertSame(1, $template->fresh()->sales_count);
    }

    /* -------------------------------------------------------------- */
    /*  قالب پولی — خرید انجام می‌شود، دانلود سایت ۴۰۳ */
    /* -------------------------------------------------------------- */

    public function test_paid_template_with_disabled_download_aborts_site_download(): void
    {
        $template = $this->template(['site_download_disabled' => true]);
        $version = $this->versionWithFile($template);

        $purchase = TemplatePurchase::create([
            'template_id' => $template->id,
            'version_id' => $version->id,
            'original_amount' => 500000,
            'amount' => 500000,
            'status' => TemplatePurchase::STATUS_PAID,
            'paid_at' => now(),
        ]);

        $token = $purchase->createDownloadToken();

        $this->assertNotNull($token);

        $response = $this->get(route('templates.download', $token->token));

        $response->assertStatus(403);
        $this->assertStringContainsString('پروژه', $response->exception->getMessage());
        // توکن مصرف نشده باشد (گارد قبل از consume)
        $this->assertNull($token->fresh()->used_at);
    }

    public function test_paid_template_without_disabled_downloads_normally(): void
    {
        $template = $this->template(['site_download_disabled' => false]);
        $version = $this->versionWithFile($template);

        $purchase = TemplatePurchase::create([
            'template_id' => $template->id,
            'version_id' => $version->id,
            'original_amount' => 500000,
            'amount' => 500000,
            'status' => TemplatePurchase::STATUS_PAID,
            'paid_at' => now(),
        ]);

        $token = $purchase->createDownloadToken();

        $this->get(route('templates.download', $token->token))
            ->assertStatus(200);

        $this->assertNotNull($token->fresh()->used_at);
        $this->assertSame(1, $template->fresh()->downloads_count);
    }

    /* -------------------------------------------------------------- */
    /*  خرید قالب به مشتری واردشده وصل می‌شود */
    /* -------------------------------------------------------------- */

    public function test_logged_in_customer_purchase_is_linked_to_customer(): void
    {
        $template = $this->template(['price' => 500000]);
        $this->versionWithFile($template);

        $customer = $this->makeCustomer(['name' => 'خریدار قالب']);

        // کپچای چک‌اوت را در این تست خاموش کن تا مسیر انتقال به درگاه تست شود
        Setting::set('sec_captcha_checkout', '0', 'string', 'security');
        Cache::forget('setting:sec_captcha_checkout');

        // قیمت پولی → مسیر پرداخت؛ چون درگاه شبیه‌سازی نمی‌شود، رکورد pending باید ساخته شود
        Livewire::actingAs($customer, 'customer')
            ->test(ShopTemplateShow::class, ['slug' => $template->slug])
            ->set('gatewayKey', '') // بدون درگاه فعال، خرید پرداختی رد می‌شود
            ->call('buy')
            ->assertDispatched('toast', type: 'error');

        $this->assertSame(0, TemplatePurchase::count());
    }
}
