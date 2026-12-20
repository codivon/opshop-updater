<?php

namespace App\Livewire\Shop;

use App\Livewire\Concerns\WithPaymentGuard;
use App\Livewire\Concerns\WithRenewalModal;
use App\Livewire\Concerns\WithToasts;
use App\Models\Customer;
use App\Models\DiscountCode;
use App\Models\Gateway;
use App\Models\Package;
use App\Models\Project;
use App\Models\Subscription;
use App\Models\SubscriptionOrder;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanDuration;
use App\Services\DiscountService;
use App\Services\RenewalService;
use App\Services\SubscriptionService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.shop')]
#[Title('طرح‌های اشتراک')]
class SubscriptionsIndex extends Component
{
    use WithPaymentGuard;
    use WithRenewalModal;
    use WithToasts;

    /** کد آپدیت مشتری */
    public string $updateCode = '';

    /** Task 94 — پروژهٔ انتخابی برای اشتراک (روی فیلد «کد آپدیت پروژه شما») */
    public string $project = '';

    /** درگاه انتخابی برای خرید */
    public string $gatewayKey = '';

    /** طرح در حال خرید (slug) */
    public string $buyingSlug = '';

    /** کد تخفیف تایپ‌شده (پیش از اعمال) */
    public string $discountCode = '';

    /** کد تخفیف اعمال‌شده (پس از اعتبارسنجی سمت سرور — کد نرمال‌شده) */
    public string $appliedCode = '';

    /** مدت اعتبار انتخابی هر طرح: [plan_id => duration_months] */
    public array $selectedDurations = [];

    public function mount(): void
    {
        $this->updateCode = (string) session('shop_update_code', '');
        $this->gatewayKey = (string) $this->gateways->first()?->key ?? '';

        // Task 94 — اگر فروشگاه فقط یک پروژهٔ فعال دارد، همان از قبل انتخاب است
        if ($this->projectOptions->count() === 1) {
            $this->project = (string) $this->projectOptions->first()->id;
        }

        // کپچای فرم پرداخت (ضدربات — درایور از پنل امنیت و امکانات)
        $this->initPaymentCaptcha();
    }

    #[Computed]
    public function plans()
    {
        return SubscriptionPlan::query()
            ->active()
            ->with([
                'packages:id,name,slug,category',
                'durations',
                // پیکربندی اختصاصی هر مدت — پکیج‌های فعال (Task 63)
                'durations.packages' => fn ($q) => $q->where('status', Package::STATUS_ACTIVE),
            ])
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();
    }

    /* ---------------------------------------------------------------- */
    /*  مدت اعتبار (چندگزینه‌ای) */
    /* ---------------------------------------------------------------- */

    /** مدت انتخاب‌شدهٔ یک طرح — یا null (فال‌بک به تک‌مدت پیش‌فرض طرح) */
    public function selectedDurationFor(SubscriptionPlan $plan): ?SubscriptionPlanDuration
    {
        $months = $this->selectedDurations[$plan->id] ?? null;

        return $months === null ? null : $plan->durationOption((int) $months);
    }

    /**
     * مدتِ نمایشی کارت/فرم: انتخاب مشتری، وگرنه اولین گزینهٔ فعال طرح
     * (هم‌راستا با پیش‌انتخاب فرم خرید — کارت هرگز قیمت گمراه‌کننده نشان نمی‌دهد)
     */
    public function displayDurationFor(SubscriptionPlan $plan): ?SubscriptionPlanDuration
    {
        if (! $plan->hasDurations()) {
            return null;
        }

        return $this->selectedDurationFor($plan) ?? $plan->durationOptions()->first();
    }

    /** مبلغ نهایی مؤثر طرح (مدت انتخابی یا پیش‌فرض) — پایهٔ محاسبهٔ کد تخفیف و پرداخت */
    public function effectiveBaseFor(SubscriptionPlan $plan): int
    {
        $option = $this->selectedDurationFor($plan);

        return $option ? $option->final_price : $plan->final_price;
    }

    /** انتخاب مدت اعتبار از کارت/فرم خرید */
    public function selectDuration(int $planId, int $months): void
    {
        /** @var SubscriptionPlan|null $plan */
        $plan = $this->plans->firstWhere('id', $planId);

        if (! $plan || ! $plan->durationOption($months)) {
            return; // مدت نامعتبر نادیده گرفته می‌شود
        }

        // با تغییر مدت، پیش‌نمایش تخفیف قبلی بر اساس مبلغ جدید به‌روز می‌شود
        $this->selectedDurations[$planId] = $months;
    }

    /* ---------------------------------------------------------------- */
    /*  جزئیات هر مدت (مودال نمایشی کارت — Task 64) */
    /* ---------------------------------------------------------------- */

    /**
     * پیکربندی مؤثر هر مدت اعتبار یک طرح (قابلیت‌ها + پکیج‌های همراه) برای
     * مودال «جزئیات مدت» در کارت فروشگاه.
     *
     * خروجی به‌صورت آرایهٔ سادهٔ JSON-پذیر است تا با @js به Alpine داده شود و
     * باز/بسته شدن مودال کاملاً سمت مرورگر باشد (بدون رفت‌وبرگشت سرور — سریع).
     * ارث‌بری رعایت می‌شود: مدت بدون پیکربندی اختصاصی = قابلیت‌ها/پکیج‌های خود طرح.
     *
     * @return array<int, array{label:string, price:string, original:string, percent:int, custom:bool, features:array<int,string>, packages:array<int, array{name:string, free:string}}>
     */
    public function durationDetailsFor(SubscriptionPlan $plan): array
    {
        if (! $plan->hasDurations()) {
            return [];
        }

        return $plan->durationOptions()
            ->map(fn (SubscriptionPlanDuration $d) => [
                'label' => $d->duration_label,
                'price' => $d->final_price <= 0 ? 'رایگان' : money($d->final_price, false).' تومان',
                'original' => ($d->has_discount && $d->final_price > 0) ? money($d->price, false).' تومان' : '',
                'percent' => (int) $d->discount_percent,
                'custom' => $d->hasOwnFeatures() || $d->hasOwnPackages(),
                // قابلیت‌های مؤثر (اختصاصی مدت یا ارث‌بری از طرح)
                'features' => array_values($d->resolvedFeatures($plan->features ?? [])),
                // پکیج‌های همراه مؤثر (اختصاصی مدت یا ارث‌بری از طرح) با برچسب ماه رایگان
                'packages' => $d->resolvedPackages($plan->packages)
                    ->map(fn ($p) => [
                        'name' => $p->name,
                        'free' => SubscriptionPlan::freeMonthsLabel((int) $p->pivot->free_months),
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * جزئیات نمایشی کارت برای مودال «قابلیت‌ها و پکیج‌ها» — برای همهٔ طرح‌ها (Task 65):
     *  - طرح چندمدتی → پیکربندی مؤثر هر مدت (durationDetailsFor)
     *  - طرح تک‌مدتی قدیمی (بدون ردیف مدت) → یک ردیف از قابلیت‌ها/پکیج‌های خود طرح
     *
     * با حذف لیست‌های بلند از بدنهٔ کارت، حالا تنها راه دیدن جزئیات همین مودال است —
     * پس برای طرح‌های تک‌مدتی هم یک ردیف ساخته می‌شود تا مودال کار کند.
     */
    public function cardDetailsFor(SubscriptionPlan $plan): array
    {
        if ($plan->hasDurations()) {
            return $this->durationDetailsFor($plan);
        }

        return [[
            'label' => $plan->duration_label,
            'price' => $plan->final_price <= 0 ? 'رایگان' : money($plan->final_price, false).' تومان',
            'original' => ($plan->discount_price > 0 && $plan->price > $plan->final_price)
                ? money($plan->price, false).' تومان' : '',
            'percent' => ($plan->discount_price > 0 && $plan->price > 0)
                ? (int) round(($plan->discount_price / max(1, $plan->price)) * 100) : 0,
            'custom' => false,
            'features' => array_values($plan->features ?? []),
            'packages' => $plan->packages
                ->map(fn ($p) => [
                    'name' => $p->name,
                    'free' => SubscriptionPlan::freeMonthsLabel((int) $p->pivot->free_months),
                ])
                ->values()
                ->all(),
        ]];
    }

    #[Computed]
    public function gateways()
    {
        return Gateway::query()
            ->active()
            ->orderBy('ordering')
            ->orderBy('name')
            ->get();
    }

    /**
     * Task 94 — پروژه‌های فعال برای سلکتِ خرید اشتراک (فقط همین صفحهٔ فروشگاه):
     * اشتراک صادرشده به همین پروژه گره می‌خورد و API پکیج/قالبِ فروشگاهِ خریدار
     * بر اساس project_idِ اشتراک کار می‌کند — بدون پروژه، فروشگاهِ خریدار محتوایی نمی‌بیند.
     */
    #[Computed]
    public function projectOptions()
    {
        return Project::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * سفارش‌های پرداخت‌شده/تعیین‌تکلیف‌شدهٔ مشتری برای همهٔ طرح‌ها — پایهٔ مشترک
     * myOrders و expiredOrders.
     *
     * Task 92 — فقط سفارش‌هایی که پرداختشان کامل شده یا وضعیت مدیریتی دارند؛
     * سفارشِ بی‌پاسخِ ناتمام از درگاه (status=pending) هیچ حالتی روی کارت نمی‌گذارد
     * (بازگشت/لغو از درگاه = پرداخت موفق نبوده).
     */
    protected function customerPlanOrders(): Collection
    {
        $code = trim($this->updateCode);

        if ($code === '') {
            return collect();
        }

        $customer = Customer::where('update_code', $code)->first();

        if (! $customer) {
            return collect();
        }

        return SubscriptionOrder::query()
            ->where('customer_id', $customer->id)
            ->whereIn('admin_status', [SubscriptionOrder::ADMIN_STATUS_PENDING, SubscriptionOrder::ADMIN_STATUS_APPROVED, SubscriptionOrder::ADMIN_STATUS_REJECTED])
            ->where(function ($q) {
                $q->where('status', SubscriptionOrder::STATUS_PAID)
                    ->orWhereIn('admin_status', [SubscriptionOrder::ADMIN_STATUS_APPROVED, SubscriptionOrder::ADMIN_STATUS_REJECTED]);
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * آیا اشتراکِ پیوسته به این سفارش هنوز زنده است؟ (فعالِ جاری یا رزروشدهٔ در انتظار)
     * اشتراک منقضی (status=active اما expires_at گذشته) «زنده» نیست — هم‌سو با
     * RenewalService::findActivePlanSubscription که انقضا را در قضاوت خرید مجدد نادیده می‌گیرد.
     */
    protected function subscriptionStillAlive(?Subscription $subscription): bool
    {
        if (! $subscription) {
            return false;
        }

        if ($subscription->status === Subscription::STATUS_RESERVED) {
            return true;
        }

        $expiresAt = $subscription->effective_expires_at;

        return $subscription->status === 'active'
            && ($expiresAt === null || $expiresAt->isFuture());
    }

    /**
     * وضعیت سفارش‌های این مشتری برای هر طرح (بنر کارت + قفل دکمهٔ خرید) —
     * فقط سفارش‌هایی که هنوز «وضعیت جاری» دارند نگه داشته می‌شوند:
     *  - در انتظار تأیید مدیر
     *  - رد شده (بنر دلیل رد؛ دکمهٔ خرید آزاد می‌ماند)
     *  - تأییدشده با اشتراکِ هنوز زنده (فعالِ جاری یا رزروشده)
     *
     * سفارشِ تأییدشده‌ای که اشتراکش منقضی شده حذف می‌شود تا بنر «این طرح برای شما
     * فعال شده است» و دکمهٔ قفل، خرید مجددِ طرح منقضی‌شده را مسدود نکند.
     */
    #[Computed]
    public function myOrders(): Collection
    {
        return $this->customerPlanOrders()
            ->filter(function (SubscriptionOrder $order) {
                if ($order->admin_status === SubscriptionOrder::ADMIN_STATUS_APPROVED) {
                    return $this->subscriptionStillAlive($order->subscription);
                }

                // pending / rejected → بنر وضعیت دارند
                return true;
            })
            ->keyBy('subscription_plan_id');
    }

    /**
     * سفارش‌های تأییدشده‌ای که اشتراکشان منقضی شده — فقط برای یادداشت خنثیِ
     * «اشتراک قبلی منقضی شده» روی کارت، بدون هیچ قفلی روی دکمهٔ خرید.
     */
    #[Computed]
    public function expiredOrders(): Collection
    {
        return $this->customerPlanOrders()
            ->filter(function (SubscriptionOrder $order) {
                if ($order->admin_status !== SubscriptionOrder::ADMIN_STATUS_APPROVED) {
                    return false;
                }

                return ! $this->subscriptionStillAlive($order->subscription);
            })
            ->keyBy('subscription_plan_id');
    }

    /**
     * Task 87 — وضعیت خرید مجدد هر طرح برای مشتری جاری (بنر + قفل دکمه):
     * [plan_id => ['state' => blocked|window|reserved, 'days', 'message', ...]]
     */
    #[Computed]
    public function renewalNotices()
    {
        $code = trim($this->updateCode);

        if ($code === '') {
            return collect();
        }

        $customer = Customer::where('update_code', $code)->first();

        if (! $customer) {
            return collect();
        }

        $service = app(RenewalService::class);

        return $this->plans
            ->mapWithKeys(fn ($plan) => [$plan->id => $service->pageNoticeForPlan($customer->id, $plan->id)])
            ->filter();
    }

    public function setBuying(string $slug): void
    {
        // با تغییر طرحِ در حال خرید، پیش‌نمایش تخفیف قبلی پاک می‌شود
        if ($this->buyingSlug !== $slug) {
            $this->appliedCode = '';
        }

        // باز کردن فرم خرید: پیش‌فرضِ انتخاب مدت = گزینهٔ اول؛
        // اگر انتخاب قبلی دیگر معتبر نباشد (مثلاً آن مدت در پنل حذف شده) هم گزینهٔ اول جایگزین می‌شود
        $plan = SubscriptionPlan::active()->where('slug', trim($slug))->first();

        if ($plan && $plan->hasDurations()) {
            $current = isset($this->selectedDurations[$plan->id])
                ? $plan->durationOption((int) $this->selectedDurations[$plan->id])
                : null;

            if (! $current) {
                $first = $plan->durationOptions()->first();

                if ($first) {
                    $this->selectedDurations[$plan->id] = (int) $first->duration_months;
                } else {
                    unset($this->selectedDurations[$plan->id]);
                }
            }
        }

        $this->buyingSlug = $this->buyingSlug === $slug ? '' : $slug;
    }

    /* ---------------------------------------------------------------- */
    /*  کد تخفیف */
    /* ---------------------------------------------------------------- */

    /** طرحِ در حال خرید (یا null) */
    protected function buyingPlan(): ?SubscriptionPlan
    {
        return $this->buyingSlug !== ''
            ? SubscriptionPlan::active()->where('slug', trim($this->buyingSlug))->first()
            : null;
    }

    /** اعمال کد تخفیف (اعتبارسنجی سمت سرور + پیش‌نمایش) */
    public function applyDiscount(DiscountService $discountService): void
    {
        $plan = $this->buyingPlan();
        $base = $plan ? $this->effectiveBaseFor($plan) : 0;

        if ($base <= 0) {
            $this->toast('ابتدا طرح موردنظر را برای خرید انتخاب کنید.', 'warning');

            return;
        }

        $result = $discountService->resolve($this->discountCode, DiscountCode::CONTEXT_SUBSCRIPTION, $base);

        if (! $result['ok']) {
            $this->appliedCode = '';
            $this->toast($result['message'], 'error');

            return;
        }

        if ($result['code'] === null) {
            $this->appliedCode = '';
            $this->toast('ابتدا یک کد تخفیف وارد کنید.', 'warning');

            return;
        }

        $this->appliedCode = $result['code']->code;
        $this->toast($result['message']);
    }

    /** حذف کد تخفیف اعمال‌شده */
    public function removeDiscount(): void
    {
        $this->discountCode = '';
        $this->appliedCode = '';
    }

    /**
     * مبلغ نهایی طرح با احتساب کد تخفیف اعمال‌شده (برای نمایش در فرم خرید).
     * پایهٔ محاسبه: مدت اعتبار انتخابی مشتری (یا تک‌مدت پیش‌فرض طرح).
     * خروجی: [base, discount, final] — بدون تخفیف معتبر → discount = 0
     */
    public function priceWithDiscount(SubscriptionPlan $plan): array
    {
        $base = $this->effectiveBaseFor($plan);

        if ($this->appliedCode === '' || $base <= 0) {
            return ['base' => $base, 'discount' => 0, 'final' => $base];
        }

        $result = app(DiscountService::class)->resolve($this->appliedCode, DiscountCode::CONTEXT_SUBSCRIPTION, $base);

        if (! $result['ok']) {
            return ['base' => $base, 'discount' => 0, 'final' => $base];
        }

        return ['base' => $base, 'discount' => $result['discount'], 'final' => $result['final']];
    }

    /**
     * رزول مجدد کد اعمال‌شده برای طرحِ در حال خرید (سازگار با partial مشترک discount-field).
     * اگر کد نامعتبر شده یا طرحی در حال خرید نباشد null برمی‌گردد.
     */
    #[Computed]
    public function appliedDiscount(): ?array
    {
        if ($this->appliedCode === '') {
            return null;
        }

        $plan = $this->buyingPlan();
        $base = $plan ? $this->effectiveBaseFor($plan) : 0;

        if ($base <= 0) {
            return null;
        }

        $result = app(DiscountService::class)->resolve($this->appliedCode, DiscountCode::CONTEXT_SUBSCRIPTION, $base);

        return $result['ok'] ? $result : null;
    }

    public function buy(SubscriptionService $service, DiscountService $discountService): void
    {
        $this->validate([
            'updateCode' => ['required', 'string', 'max:64'],
        ], [
            'updateCode.required' => 'کد آپدیت الزامی است.',
        ]);

        $plan = SubscriptionPlan::active()->where('slug', trim($this->buyingSlug))->first();

        if (! $plan) {
            $this->toast('طرح انتخاب‌شده معتبر نیست.', 'error');

            return;
        }

        $customer = Customer::query()
            ->where('update_code', trim($this->updateCode))
            ->first();

        if (! $customer) {
            $this->toast('کد آپدیت نامعتبر است.', 'error');

            return;
        }

        if ($customer->status !== 'active') {
            $this->toast('حساب این مشتری غیرفعال است.', 'error');

            return;
        }

        // ---- Task 94 — پروژهٔ اشتراک (الزامی وقتی فروشگاه پروژهٔ فعال دارد) ----
        $projectId = null;

        if ($this->projectOptions->isNotEmpty()) {
            if ($this->project === '') {
                $this->toast('پروژهٔ موردنظر را انتخاب کنید؛ اشتراک برای همان پروژه ثبت می‌شود.', 'error');

                return;
            }

            $projectId = (int) $this->project;

            if (! $this->projectOptions->firstWhere('id', $projectId)) {
                $this->toast('پروژهٔ انتخاب‌شده معتبر نیست.', 'error');

                return;
            }
        }

        // ---- Task 88 — گارد خرید مجدد طرح (مودال مدرن محدودیت) ----
        $renewal = app(RenewalService::class)->evaluateSubscriptionRenewal($customer->id, $plan->id);

        if (! $renewal['allowed']) {
            $this->openRenewalModal($renewal, 'plan');

            return;
        }

        // ---- مدت اعتبار انتخابی (طرح‌های چندمدتی) ----
        /** @var SubscriptionPlanDuration|null $durationOption */
        $durationOption = $this->selectedDurationFor($plan);

        if ($plan->hasDurations() && ! $durationOption) {
            $this->toast('یک مدت اعتبار برای این طرح انتخاب کنید.', 'error');

            return;
        }

        $durationMonths = $durationOption ? (int) $durationOption->duration_months : null;

        // مبلغ مؤثر بر اساس مدت انتخابی (فال‌بک: تک‌مدت پیش‌فرض طرح)
        $effectiveFinal = $durationOption ? $durationOption->final_price : $plan->final_price;

        // ---- کد تخفیف (راستی‌آزمایی مجدد سمت سرور) ----
        $coupon = null;
        $base = $effectiveFinal;
        $couponFinal = $effectiveFinal; // مبلغ نهایی پس از کد تخفیف (بدون کد معتبر = خود مبلغ)

        if ($base > 0) {
            $couponResult = $discountService->resolve(
                $this->appliedCode !== '' ? $this->appliedCode : $this->discountCode,
                DiscountCode::CONTEXT_SUBSCRIPTION,
                $base
            );

            if (! $couponResult['ok']) {
                $this->appliedCode = '';
                $this->toast($couponResult['message'], 'error');

                return;
            }

            $coupon = $couponResult['code'];
            $couponFinal = (int) $couponResult['final'];
        }

        // ---- کپچای فرم پرداخت (ضدربات) — برای مسیرِ پرداختِ قبل از کد تخفیف ----
        // Task 108 — فیلد کپچا در ویو به «مبلغ پایهٔ قبل از کد تخفیف» گره خورده است؛
        // وقتی طرح/مدت انتخابی مبلغ پایه دارد، کپچا همیشه نمایان است — حتی وقتی کد
        // تخفیف ۱۰۰٪ کل مبلغ را پوشش می‌دهد — پس راستی‌آزمایی هم در همان حالت لازم است.
        // (طرحِ ذاتاً رایگان نه فیلد کپچا دارد نه راستی‌آزمایی.)
        if ($base > 0 && ! $this->verifyPaymentCaptcha()) {
            return;
        }

        // ---- گارد IP ایران: انتقال به درگاه فقط از IP ایران (ضد فیلترشکن/VPN) ----
        // درخواست رایگان (طرح رایگان یا کوپنِ کامل) به درگاه نمی‌رود، پس این گارد فقط
        // برای مسیر پرداختِ واقعی اعمال می‌شود.
        if ($couponFinal > 0 && ! $this->ensurePaymentIpAllowed()) {
            return;
        }

        try {
            $result = $service->purchase(
                $customer,
                $plan,
                $effectiveFinal > 0 && $this->gatewayKey !== '' ? $this->gatewayKey : null,
                null,
                $coupon,
                $durationMonths,
                $projectId,
            );
        } catch (\Throwable $e) {
            $this->toast($e->getMessage(), 'error');

            return;
        }

        session()->put('shop_update_code', trim($this->updateCode));

        $order = $result['order'];

        // رایگان → مستقیم صفحه نتیجه (در انتظار تأیید مدیر)
        if (($result['is_free'] ?? false)) {
            $this->redirect(route('subscription.result', ['order' => $order, 'token' => $order->access_token]), navigate: true);

            return;
        }

        // پولی → درگاه
        $this->redirect($result['payment_url'], navigate: false);
    }

    /** کلیک روی دکمهٔ قفل‌شدهٔ خرید طرح → نمایش مودال زیبای محدودیت (Task 88) */
    public function showRenewalInfo(int $planId): void
    {
        $notice = $this->renewalNotices->get($planId);

        if (! $notice) {
            return;
        }

        $this->openRenewalModalFromNotice($notice, 'plan');
    }

    public function render()
    {
        return view('livewire.shop.subscriptions-index');
    }
}
