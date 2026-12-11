<?php

namespace App\Observers;

use App\Models\ContactMessage;
use App\Models\Customer;
use App\Models\PackagePurchase;
use App\Models\ProductPurchase;
use App\Models\Subscription;
use App\Models\SubscriptionOrder;
use App\Models\TemplatePurchase;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Support\AdminNotifier;
use App\Support\ApiCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Task 105 — اطلاع‌رسانی «همهٔ رویدادها» به مدیران از طریق observer مدل‌ها
 *
 * مزیت رجیستری مدل‌محور: هر مسیری که مدل را تغییر دهد (کال‌بک درگاه، verify
 * مکمل API، تأیید دستی مدیر، فعال‌سازی رزرو تمدید، خرید رایگان و…) خودکار
 * نوتیف می‌شود؛ هیچ مسیری از قلم نمی‌افتد.
 */
class AdminEventObserver
{
    /* ============================ دیسپچ عمومی ============================ */

    public function created(Model $model): void
    {
        $this->handle($model, null);
    }

    public function updated(Model $model): void
    {
        if ($model->wasChanged('status')) {
            $this->handle($model, $model->getOriginal('status'));
        }
    }

    protected function handle(Model $model, ?string $oldStatus): void
    {
        match ($model::class) {
            PackagePurchase::class => $this->purchase($model, $oldStatus, 'package'),
            ProductPurchase::class => $this->purchase($model, $oldStatus, 'product'),
            TemplatePurchase::class => $this->purchase($model, $oldStatus, 'template'),
            SubscriptionOrder::class => $this->subscriptionOrder($model, $oldStatus),
            Subscription::class => $this->subscription($model, $oldStatus),
            Customer::class => $this->customer($model),
            ContactMessage::class => $this->contactMessage($model),
            Ticket::class => $this->ticket($model),
            TicketReply::class => $this->ticketReply($model),
            default => null,
        };
    }

    /* ============================ خریدها ============================ */

    private function purchase($p, ?string $oldStatus, string $type): void
    {
        // دسترسیِ API این مشتری تغییر کرده (لایسنس/خرید) — کش پاسخ‌های API او باطل شود
        ApiCache::bumpCustomer((int) $p->customer_id);

        [$name, $label] = match ($type) {
            'package' => [$p->package?->name ?? 'پکیج', 'پکیج'],
            'product' => [$p->product?->name ?? 'پروژه', 'پروژه'],
            default => [$p->template?->name ?? 'قالب', 'قالب'],
        };

        $url = match ($type) {
            'package' => $p->id ? route('admin.purchases.show', $p) : null,
            'product' => $p->product_id ? route('admin.products.show', $p->product_id) : null,
            default => $p->template_id ? route('admin.templates.show', $p->template_id) : null,
        };

        // فعال‌شدن رزرو تمدید: به‌جای «خرید»، پیام فعال‌سازی می‌رود
        if (method_exists($p, 'isReserved') && $p->isReserved() && $oldStatus !== null) {
            AdminNotifier::simple('purchase', 'رزرو تمدید فعال شد', $label." «{$name}» پس از پایان دورهٔ قبلی فعال شد — مشتری: ".($p->customer?->name ?? '—'), [
                'type' => $type,
                'customer' => $p->customer?->name ?? '—',
                'amount' => (int) $p->amount,
            ], $url);

            return;
        }

        if ($p->status === $p::STATUS_PAID && $oldStatus !== $p::STATUS_PAID) {
            $free = ((int) $p->amount) === 0;
            $verb = $free ? 'دریافت شد' : 'تأیید شد';

            AdminNotifier::simple('purchase', $label.' '.$verb, $label." «{$name}» {$verb}".' — مشتری: '.($p->customer?->name ?? 'مهمان').($free ? '' : ' — مبلغ: '.number_format((int) $p->amount).' تومان'), [
                'type' => $type,
                'customer' => $p->customer?->name ?? 'مهمان',
                'amount' => (int) $p->amount,
                'gateway' => $p->gateway ?? null,
            ], $url);

            return;
        }

        if ($p->status === $p::STATUS_FAILED && $oldStatus !== null && $oldStatus !== $p::STATUS_FAILED) {
            AdminNotifier::simple('payment_failed', 'پرداخت ناموفق', "پرداخت {$label} «{$name}» ناموفق بود — مشتری: ".($p->customer?->name ?? 'مهمان'), [
                'type' => $type,
                'customer' => $p->customer?->name ?? 'مهمان',
            ], $url);
        }
    }

    private function subscriptionOrder($o, ?string $oldStatus): void
    {
        ApiCache::bumpCustomer((int) $o->customer_id);

        if ($o->status === $o::STATUS_PAID && $oldStatus !== $o::STATUS_PAID) {
            AdminNotifier::simple('subscription', 'اشتراک پرداخت شد', 'سفارش اشتراک «'.$o->plan_name.'» پرداخت شد — مشتری: '.($o->customer?->name ?? '—').' — مبلغ: '.number_format((int) $o->final_amount).' تومان', [
                'customer' => $o->customer?->name ?? '—',
                'amount' => (int) $o->final_amount,
            ], route('admin.subscriptions.orders'));
        }
    }

    private function subscription($s, ?string $oldStatus): void
    {
        ApiCache::bumpCustomer((int) $s->customer_id);

        if ($s->status === 'active' && $oldStatus !== 'active') {
            AdminNotifier::simple('subscription', 'اشتراک فعال شد', 'اشتراک «'.($s->plan?->name ?? 'طرح').'» برای '.($s->customer?->name ?? 'مشتری').' فعال شد.', [
                'customer' => $s->customer?->name ?? '—',
            ], route('admin.subscriptions.index'));
        }
    }

    /* ============================ ثبت‌نام / پیام / تیکت ============================ */

    private function customer($c): void
    {
        AdminNotifier::simple('customer', 'مشتری جدید ثبت‌نام کرد', ($c->name ?: 'مشتری').($c->phone ? ' ('.$c->phone.')' : '').' به مشتریان اضافه شد.', [
            'customer' => $c->name ?: '—',
        ], route('admin.customers.show', $c));
    }

    private function contactMessage($m): void
    {
        AdminNotifier::simple('message', 'پیام جدید تماس با ما', ($m->name ?: 'کاربر').': '.Str::limit((string) $m->message, 90), [
            'name' => $m->name,
            'request_type' => $m->request_type ?? null,
        ], route('admin.messages.index'));
    }

    private function ticket($t): void
    {
        AdminNotifier::simple('ticket', 'تیکت پشتیبانی جدید', ($t->customer?->name ?? 'مشتری').': '.Str::limit((string) $t->subject, 90), [
            'customer' => $t->customer?->name ?? '—',
        ], route('admin.tickets.index'));
    }

    private function ticketReply($r): void
    {
        // فقط پاسخِ مشتری برای مدیر جالب است؛ پاسخ مدیر برای مدیر نوتیف نمی‌رود
        if ($r->author_type === TicketReply::AUTHOR_ADMIN) {
            return;
        }

        AdminNotifier::simple('ticket', 'پاسخ جدید مشتری روی تیکت', ($r->ticket?->customer?->name ?? 'مشتری').': '.Str::limit((string) $r->body, 90), [
            'customer' => $r->ticket?->customer?->name ?? '—',
        ], route('admin.tickets.index'));
    }
}
