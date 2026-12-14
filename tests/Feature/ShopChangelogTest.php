<?php

namespace Tests\Feature;

use App\Livewire\Shop\Changelog;
use App\Models\Package;
use App\Models\PackageVersion;
use App\Models\Product;
use App\Models\ProductVersion;
use App\Models\Project;
use App\Models\Template;
use App\Models\TemplateVersion;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * ممیزی سئو — صفحهٔ عمومی تغییرات نباید به نسخه‌های آیتم غیرفعال لینک بدهد:
 * لینک صفحهٔ پکیج/محصول/قالبِ پیش‌نویس یا بایگانی در فروشگاه 404 می‌دهد و
 * گوگل آن را «Not found (404)» ثبت می‌کند (بازگشت واقعی: /packages/ai-catalog).
 */
class ShopChangelogTest extends TestCase
{
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->project = Project::create([
            'name' => 'پروژهٔ چنج‌لاگ',
            'slug' => 'changelog-proj-'.Str::random(6),
        ]);
    }

    private function package(string $status): Package
    {
        return Package::create([
            'project_id' => $this->project->id,
            'name' => 'پکیج '.$status,
            'slug' => 'ch-pkg-'.$status.'-'.Str::random(5),
            'status' => $status,
        ]);
    }

    private function version(Package $package, string $status): PackageVersion
    {
        return PackageVersion::create([
            'package_id' => $package->id,
            'version' => '1.0.0',
            'status' => $status,
            'file_path' => 'packages/'.$package->slug.'/v1.zip',
            'file_size' => 1024,
            'release_date' => now(),
        ]);
    }

    public function test_version_of_active_package_appears_with_link(): void
    {
        $package = $this->package(Package::STATUS_ACTIVE);
        $this->version($package, PackageVersion::STATUS_ACTIVE);

        Livewire::test(Changelog::class)
            ->assertOk()
            ->assertSee(route('shop.package', $package->slug), escape: false);
    }

    public function test_version_of_draft_package_is_hidden_so_no_404_link(): void
    {
        $draft = $this->package(Package::STATUS_DRAFT);
        $this->version($draft, PackageVersion::STATUS_ACTIVE);

        $active = $this->package(Package::STATUS_ACTIVE);
        $this->version($active, PackageVersion::STATUS_ACTIVE);

        Livewire::test(Changelog::class)
            ->assertOk()
            ->assertDontSee(route('shop.package', $draft->slug), escape: false)
            ->assertSee(route('shop.package', $active->slug), escape: false);
    }

    public function test_versions_of_draft_product_and_template_are_hidden(): void
    {
        $draftProduct = Product::create([
            'name' => 'محصول پیش‌نویس',
            'slug' => 'ch-prod-'.Str::random(5),
            'status' => Product::STATUS_DRAFT,
        ]);

        ProductVersion::create([
            'product_id' => $draftProduct->id,
            'version' => '1.0.0',
            'status' => ProductVersion::STATUS_ACTIVE,
            'file_path' => 'products/'.$draftProduct->slug.'/v1.zip',
            'file_size' => 1024,
            'release_date' => now(),
        ]);

        $draftTemplate = Template::create([
            'name' => 'قالب پیش‌نویس',
            'slug' => 'ch-tpl-'.Str::random(5),
            'status' => Template::STATUS_DRAFT,
        ]);

        TemplateVersion::create([
            'template_id' => $draftTemplate->id,
            'version' => '1.0.0',
            'status' => TemplateVersion::STATUS_ACTIVE,
            'file_path' => 'templates/'.$draftTemplate->slug.'/v1.zip',
            'file_size' => 1024,
            'release_date' => now(),
        ]);

        Livewire::test(Changelog::class)
            ->assertOk()
            ->assertDontSee(route('shop.product', $draftProduct->slug), escape: false)
            ->assertDontSee(route('shop.template', $draftTemplate->slug), escape: false);
    }
}
