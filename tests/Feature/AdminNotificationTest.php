<?php

namespace Tests\Feature;

use App\Livewire\Notifications\Index;
use App\Models\ContactMessage;
use App\Models\Customer;
use App\Models\Package;
use App\Models\PackageLicense;
use App\Models\PackagePurchase;
use App\Models\Product;
use App\Models\ProductPurchase;
use App\Models\Project;
use App\Models\PushSubscription;
use App\Models\Setting;
use App\Models\SubscriptionOrder;
use App\Models\SubscriptionPlan;
use App\Models\Template;
use App\Models\TemplatePurchase;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use App\Services\WebPushService;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Task 105 — سیستم نوتیفیکیشن مدیران:
 * هر رویداد سیستم (خرید/ثبت‌نام/پیام/تیکت/اشتراک/انقضای لایسنس) باید ردیف
 * database notification برای همهٔ مدیرانِ فعال بسازد.
 */
class AdminNotificationTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'مدیر نوتیف',
            'email' => 'notify-admin@test.local',
            'password' => 'secret123',
            'role' => 'admin',
            'status' => 'active',
        ]);

        Cache::forget('admin-notifier:admin-ids');
    }

    /** آخرین نوتیف (در تست‌ها رویدادها در یک ثانیه می‌افتند → فیلتر kind از مرتب‌سازی مطمئن‌تر است) */
    private function latestData(?string $kind = null): array
    {
        $query = $this->admin->notifications()->latest();

        if ($kind !== null) {
            $query->where('data->kind', $kind);
        }

        $n = $query->first();

        $this->assertNotNull($n, "notification row (kind={$kind}) must exist");

        return $n->data;
    }

    private static int $customerSeq = 0;

    private function makePackage(): Package
    {
        return Package::create([
            'project_id' => Project::create([
                'name' => 'پروژهٔ نوتیف',
                'slug' => 'notif-project-'.uniqid(),
            ])->id,
            'name' => 'پکیج نوتیف '.uniqid(),
            'slug' => 'notif-pkg-'.uniqid(),
            'status' => Package::STATUS_ACTIVE,
        ]);
    }

    private function makeProduct(): Product
    {
        return Product::create([
            'name' => 'پروژهٔ نوتیف '.uniqid(),
            'slug' => 'notif-prd-'.uniqid(),
            'short_description' => 'کوتاه',
            'price' => 50000,
            'is_free' => false,
            'status' => Product::STATUS_ACTIVE,
        ]);
    }

    private function makeTemplate(): Template
    {
        return Template::create([
            'name' => 'قالب نوتیف '.uniqid(),
            'slug' => 'notif-tpl-'.uniqid(),
            'status' => Template::STATUS_ACTIVE,
        ]);
    }

    private function makeCustomer(string $name, array $attrs = []): Customer
    {
        self::$customerSeq++;

        return Customer::create(array_merge([
            'name' => $name,
            'email' => 'notif-'.self::$customerSeq.'@test.local',
            'website_url' => 'https://shop-'.self::$customerSeq.'.test.local',
            'update_code' => 'NTF'.str_pad((string) self::$customerSeq, 9, '0', STR_PAD_LEFT),
        ], $attrs));
    }

    public function test_package_purchase_paid_creates_notification(): void
    {
        $customer = $this->makeCustomer('خریدار پکیج');

        $purchase = PackagePurchase::create([
            'package_id' => $this->makePackage()->id,
            'customer_id' => $customer->id,
            'amount' => 120000,
            'status' => PackagePurchase::STATUS_PENDING,
            'gateway' => 'zarinpal',
            'transaction_id' => 'NOTIF-PKG-1',
        ]);

        // transition به paid
        $purchase->update(['status' => PackagePurchase::STATUS_PAID]);

        $data = $this->latestData('purchase');

        $this->assertSame('purchase', $data['kind']);
        $this->assertStringContainsString('پکیج', $data['title']);
        $this->assertSame(120000, $data['meta']['amount'] ?? $data['meta']['amount']);
        $this->assertFalse($this->admin->notifications()->latest()->first()->read_at !== null);
    }

    public function test_product_purchase_paid_creates_notification(): void
    {
        $customer = $this->makeCustomer('خریدار پروژه');

        $purchase = ProductPurchase::create([
            'customer_id' => $customer->id,
            'product_id' => $this->makeProduct()->id,
            'amount' => 0,
            'status' => ProductPurchase::STATUS_PENDING,
        ]);

        $purchase->update(['status' => ProductPurchase::STATUS_PAID]);

        $this->assertSame('purchase', $this->latestData('purchase')['kind']);
    }

    public function test_template_purchase_paid_creates_notification(): void
    {
        $customer = $this->makeCustomer('خریدار قالب');

        $purchase = TemplatePurchase::create([
            'customer_id' => $customer->id,
            'template_id' => $this->makeTemplate()->id,
            'amount' => 89000,
            'status' => TemplatePurchase::STATUS_PENDING,
        ]);

        $purchase->update(['status' => TemplatePurchase::STATUS_PAID]);

        $this->assertSame('purchase', $this->latestData('purchase')['kind']);
    }

    public function test_failed_payment_creates_warning_notification(): void
    {
        $customer = $this->makeCustomer('خریدار ناموفق');

        $purchase = PackagePurchase::create([
            'customer_id' => $customer->id,
            'package_id' => $this->makePackage()->id,
            'amount' => 50000,
            'status' => PackagePurchase::STATUS_PENDING,
        ]);

        $purchase->update(['status' => PackagePurchase::STATUS_FAILED]);

        $this->assertSame('payment_failed', $this->latestData('payment_failed')['kind']);
    }

    public function test_no_duplicate_notification_for_same_status(): void
    {
        $customer = $this->makeCustomer('بدون تکرار');

        $purchase = PackagePurchase::create([
            'customer_id' => $customer->id,
            'package_id' => $this->makePackage()->id,
            'amount' => 10000,
            'status' => PackagePurchase::STATUS_PENDING,
        ]);

        $purchase->update(['status' => PackagePurchase::STATUS_PAID]);
        $count1 = $this->admin->notifications()->count();

        // ذخیرهٔ مجدد بدون تغییر وضعیت → نوتیف دوم نباید بیاید
        $purchase->refresh();
        $purchase->update(['status' => PackagePurchase::STATUS_PAID]);
        $count2 = $this->admin->notifications()->count();

        $this->assertSame($count1, $count2);
    }

    public function test_new_customer_registration_notifies_admins(): void
    {
        $customer = $this->makeCustomer('مشتری نوتیف', ['phone' => '09121111111']);

        $data = $this->latestData('customer');

        $this->assertSame('customer', $data['kind']);
        $this->assertStringContainsString('مشتری نوتیف', $data['body']);
    }

    public function test_contact_message_notifies_admins(): void
    {
        ContactMessage::create([
            'name' => 'پیام‌دهنده',
            'phone' => '09122222222',
            'request_type' => 'order',
            'message' => 'سلام این یک پیام آزمایشی است',
            'status' => ContactMessage::STATUS_NEW,
            'ip' => '127.0.0.1',
        ]);

        $data = $this->latestData();

        $this->assertSame('message', $data['kind']);
        $this->assertStringContainsString('پیام‌دهنده', $data['body']);
    }

    public function test_ticket_and_customer_reply_notify_admins(): void
    {
        $customer = $this->makeCustomer('تیکت‌زن');

        $ticket = Ticket::create([
            'customer_id' => $customer->id,
            'subject' => 'مشکل در نصب پکیج',
            'status' => Ticket::STATUS_OPEN,
        ]);

        $this->assertSame('ticket', $this->latestData('ticket')['kind']);

        TicketReply::create([
            'ticket_id' => $ticket->id,
            'author_type' => TicketReply::AUTHOR_ADMIN,
            'body' => 'پاسخ پشتیبانی',
        ]);

        $countAfterAdminReply = $this->admin->notifications()->count();

        TicketReply::create([
            'ticket_id' => $ticket->id,
            'author_type' => TicketReply::AUTHOR_CUSTOMER,
            'body' => 'مجدد همان مشکل را دارم',
        ]);

        // پاسخ مدیر نوتیف نمی‌رود؛ پاسخ مشتری می‌رود
        $this->assertSame($countAfterAdminReply + 1, $this->admin->notifications()->count());
        $this->assertSame('ticket', $this->latestData('ticket')['kind']);
    }

    public function test_subscription_order_paid_notifies_admins(): void
    {
        $customer = $this->makeCustomer('خریدار اشتراک');

        $plan = SubscriptionPlan::create([
            'name' => 'طرح نوتیف',
            'slug' => 'notif-plan-'.uniqid(),
            'price' => 250000,
            'duration_months' => 6,
            'status' => 'active',
        ]);

        $order = SubscriptionOrder::create([
            'customer_id' => $customer->id,
            'subscription_plan_id' => $plan->id,
            'plan_name' => $plan->name,
            'amount' => 250000,
            'final_amount' => 250000,
            'status' => SubscriptionOrder::STATUS_PENDING,
            'transaction_id' => 'NOTIF-SUB-1',
        ]);

        $order->update(['status' => SubscriptionOrder::STATUS_PAID]);

        $data = $this->latestData('subscription');

        $this->assertSame('subscription', $data['kind']);
        $this->assertStringContainsString('طرح نوتیف', $data['body']);
    }

    public function test_license_expiry_command_notifies_once_per_day(): void
    {
        $customer = $this->makeCustomer('صاحب لایسنس');

        PackageLicense::create([
            'package_id' => $this->makePackage()->id,
            'customer_id' => $customer->id,
            'license_key' => 'LIC-EXP-1',
            'status' => PackageLicense::STATUS_ACTIVE,
            'starts_at' => now(),
            'expires_at' => now()->addDays(5),
        ]);

        $this->artisan('notifications:check-expiry')->assertSuccessful();

        $notifications = $this->admin->notifications()->where('data->kind', 'license_expiry')->get();
        $this->assertSame(1, $notifications->count());

        // اجرای دوباره در همان روز → تکرار نمی‌آید
        $this->artisan('notifications:check-expiry')->assertSuccessful();
        $this->assertSame(1, $this->admin->notifications()->where('data->kind', 'license_expiry')->count());
    }

    public function test_notifications_page_and_bell_render_for_admin(): void
    {
        $this->actingAs($this->admin);

        ContactMessage::create([
            'name' => 'برای صفحه',
            'phone' => '09123333333',
            'request_type' => 'info',
            'message' => 'پیام برای صفحهٔ نوتیفیکیشن',
            'status' => ContactMessage::STATUS_NEW,
            'ip' => '127.0.0.1',
        ]);

        $this->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee('نوتیفیکیشن‌ها');

        Livewire::test(Index::class)
            ->assertOk()
            ->call('markAllRead');

        $this->assertSame(0, $this->admin->fresh()->unreadNotifications()->count());
    }

    public function test_push_subscription_endpoints_store_and_delete(): void
    {
        $this->actingAs($this->admin);

        // کلیدهای VAPID در تست تنظیم نیستند؛ endpoint باید مستقل کار کند
        $this->postJson(route('admin.notifications.push.subscribe'), [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/test-endpoint-1',
            'keys' => ['p256dh' => 'key1', 'auth' => 'auth1'],
        ])->assertOk();

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $this->admin->id,
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/test-endpoint-1',
            // ایندکس unique کوتاه هاست (سقف ۱۰۰۰ بایت) روی هش sha256 است نه خود endpoint
            'endpoint_hash' => hash('sha256', 'https://fcm.googleapis.com/fcm/send/test-endpoint-1'),
        ]);

        // ثبت همان endpoint برای همان مدیر → رکورد تکراری نمی‌سازد (دوباره hash دار)
        $this->postJson(route('admin.notifications.push.subscribe'), [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/test-endpoint-1',
            'keys' => ['p256dh' => 'key2', 'auth' => 'auth2'],
        ])->assertOk();

        $this->assertSame(1, PushSubscription::count());

        $this->deleteJson(route('admin.notifications.push.unsubscribe'), [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/test-endpoint-1',
        ])->assertOk();

        $this->assertDatabaseMissing('push_subscriptions', [
            'endpoint_hash' => hash('sha256', 'https://fcm.googleapis.com/fcm/send/test-endpoint-1'),
        ]);
    }

    public function test_web_push_broadcast_is_safe_without_vapid_keys(): void
    {
        // بدون کلید VAPID → broadcast بی‌صدا از رد می‌شود و خطا نمی‌دهد
        WebPushService::broadcast(['kind' => 'purchase', 'title' => 'تست', 'body' => 'بدون کلید', 'at' => now()->timestamp]);

        $this->assertTrue(true);
    }

    public function test_vapid_keys_generate_automatically_without_terminal(): void
    {
        // Task 105c — کاربر به ترمینال هاست دسترسی ندارد؛ کلیدهای VAPID باید
        // در نخستین استفاده (رندر پنل/broadcast) خودکار ساخته و ذخیره شوند
        $this->assertSame(0, Setting::query()->where('key', 'push_vapid_public_key')->count());

        $public = WebPushService::ensureVapidKeys();

        $this->assertNotSame('', $public);
        // کلید VAPID استاندارد base64url است
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{40,}$/', $public);

        $this->assertDatabaseHas('settings', ['key' => 'push_vapid_public_key', 'value' => $public]);
        $this->assertDatabaseHas('settings', ['key' => 'push_vapid_private_key']);

        // فراخوانی دوباره → همان کلید بازگردانده می‌شود (بدون بازسازی/رکورد تکراری)
        $this->assertSame($public, WebPushService::ensureVapidKeys());
        $this->assertSame(1, Setting::query()->where('key', 'push_vapid_public_key')->count());

        // پنل با کلید خودکار «آمادهٔ سیستمی» می‌شود
        $this->assertTrue(WebPushService::available());
    }
}
