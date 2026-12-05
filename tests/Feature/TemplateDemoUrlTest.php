<?php

namespace Tests\Feature;

use App\Livewire\Shop\TemplateShow as ShopTemplateShow;
use App\Livewire\Templates\Index as TemplatesIndex;
use App\Livewire\Templates\Show as TemplatesShow;
use App\Models\Project;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Task 100 — آدرس دموی قالب (پیش‌نمایش آنلاین):
 *
 *  - فرم افزودن/ویرایش پنل فیلد demo_url را ذخیره می‌کند (URL معتبر یا خالی=null)
 *  - URL نامعتبر با پیام فارسی رد می‌شود
 *  - ویرایش از صفحهٔ جزئیات قالب (Templates\Show) هم کار می‌کند
 *  - صفحهٔ فروشگاه فقط وقتی demo_url ثبت شده دکمهٔ «پیش‌نمایش آنلاین» می‌سازد
 *    (لایهٔ شیشه‌ای روی تصویر + دکمهٔ گرادیانی در ستون اطلاعات) با target=_blank
 */
class TemplateDemoUrlTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'مدیر قالب',
            'email' => 'admin-demo-'.uniqid().'@example.com',
            'password' => 'password123',
            'role' => 'admin',
            'status' => 'active',
        ]);
    }

    private function project(): Project
    {
        return Project::create(['name' => 'پروژهٔ دمو', 'slug' => 'demo-proj-'.uniqid(), 'status' => 'active']);
    }

    private function template(array $overrides = []): Template
    {
        return Template::create(array_merge([
            'project_id' => $this->project()->id,
            'name' => 'قالب ویتترین',
            'slug' => 'vitrin-'.uniqid(),
            'status' => Template::STATUS_ACTIVE,
            'price' => 500000,
        ], $overrides));
    }

    /* -------------------------------------------------------------- */
    /*  فرم پنل (مودال افزودن/ویرایش) */
    /* -------------------------------------------------------------- */

    public function test_admin_modal_saves_demo_url(): void
    {
        $project = $this->project();

        $this->actingAs($this->admin);

        Livewire::test(TemplatesIndex::class)
            ->call('create')
            ->set('form.name', 'قالب فروشگاهی ویتترین')
            ->set('form.project_id', (string) $project->id)
            ->set('form.status', Template::STATUS_ACTIVE)
            ->set('form.demo_url', 'https://demo.example.com/vitrin')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showModal', false);

        $template = Template::where('name', 'قالب فروشگاهی ویتترین')->first();

        $this->assertNotNull($template);
        $this->assertSame('https://demo.example.com/vitrin', $template->demo_url);
    }

    public function test_invalid_demo_url_is_rejected_with_persian_message(): void
    {
        $project = $this->project();

        $this->actingAs($this->admin);

        $component = Livewire::test(TemplatesIndex::class)
            ->call('create')
            ->set('form.name', 'قالب دموی خراب')
            ->set('form.project_id', (string) $project->id)
            ->set('form.status', Template::STATUS_ACTIVE)
            ->set('form.demo_url', 'not-a-valid-url')
            ->call('save');

        $component->assertHasErrors(['form.demo_url']);

        // مودال باید باز بماند و پیام فارسی نمایش داده شود
        $this->assertTrue($component->get('showModal'));
        $this->assertStringContainsString('آدرس دمو معتبر نیست', $component->errors()->first('form.demo_url'));

        $this->assertNull(Template::where('name', 'قالب دموی خراب')->first());
    }

    public function test_empty_demo_url_is_saved_as_null(): void
    {
        $project = $this->project();

        $this->actingAs($this->admin);

        Livewire::test(TemplatesIndex::class)
            ->call('create')
            ->set('form.name', 'قالب بدون دمو')
            ->set('form.project_id', (string) $project->id)
            ->set('form.status', Template::STATUS_ACTIVE)
            ->set('form.demo_url', '')
            ->call('save')
            ->assertHasNoErrors();

        $template = Template::where('name', 'قالب بدون دمو')->first();

        $this->assertNotNull($template);
        $this->assertNull($template->demo_url);
    }

    public function test_edit_modal_prefills_demo_url(): void
    {
        $template = $this->template(['demo_url' => 'https://demo.example.com/prefill']);

        $this->actingAs($this->admin);

        Livewire::test(TemplatesIndex::class)
            ->call('edit', $template->id)
            ->assertSet('form.demo_url', 'https://demo.example.com/prefill');
    }

    /* -------------------------------------------------------------- */
    /*  ویرایش از صفحهٔ جزئیات قالب (Templates\Show) */
    /* -------------------------------------------------------------- */

    public function test_show_page_updates_demo_url(): void
    {
        $template = $this->template();

        $this->actingAs($this->admin);

        Livewire::test(TemplatesShow::class, ['template' => $template])
            ->call('openEditTemplate')
            ->set('form.demo_url', 'https://demo.example.com/updated')
            ->call('saveTemplate')
            ->assertHasNoErrors()
            ->assertSet('showModal', false);

        $this->assertSame('https://demo.example.com/updated', $template->refresh()->demo_url);
    }

    /* -------------------------------------------------------------- */
    /*  صفحهٔ فروشگاه */
    /* -------------------------------------------------------------- */

    public function test_shop_page_shows_preview_button_when_demo_url_exists(): void
    {
        $template = $this->template(['demo_url' => 'https://demo.example.com/vitrin']);

        Livewire::test(ShopTemplateShow::class, ['slug' => $template->slug])
            ->assertSee('پیش‌نمایش آنلاین')
            ->assertSeeHtml('href="https://demo.example.com/vitrin"');
    }

    public function test_shop_page_hides_preview_button_without_demo_url(): void
    {
        $template = $this->template(['demo_url' => null]);

        Livewire::test(ShopTemplateShow::class, ['slug' => $template->slug])
            ->assertDontSee('پیش‌نمایش آنلاین');
    }
}
