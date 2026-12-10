{{-- Task 102 — بازطراحی کامل پروفایل مشتری: سایدبار سمت راست (RTL) + داشبورد به‌عنوان اولین منو
     + بخش‌های جدید «پروژه‌های من» (خریدهای محصول با دانلود) و «قالب‌های من» (فقط نمایش) --}}
<div class="mx-auto w-full max-w-7xl px-4 pt-8 sm:px-6">
@php($customer = auth('customer')->user())

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-4">

        {{-- ==================== سایدبار (در دسکتاپ سمت راست — RTL) ==================== --}}
        <aside class="lg:col-span-1" role="navigation" aria-label="منوی پنل مشتری">
            <div class="lg:sticky" style="top: 80px; height: max-content;">
                <div class="card overflow-hidden p-0">

                    {{-- هدر سایدبار: مشتری + طرح اشتراک + کد آپدیت --}}
                    <div class="relative overflow-hidden p-5 pb-4">
                        <div class="pointer-events-none absolute inset-0 opacity-[0.06]" aria-hidden="true"
                             style="background-image: linear-gradient(#0d9488 1px, transparent 1px), linear-gradient(90deg, #0d9488 1px, transparent 1px); background-size: 24px 24px;"></div>
                        <div class="relative flex items-center gap-3">
                            <x-avatar :name="$customer?->name ?? 'مشتری'" size="lg" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-black text-zinc-900 dark:text-zinc-50">{{ $customer?->name ?: 'مشتری' }}</p>
                                <p class="mt-0.5 truncate text-[11px] text-zinc-500 dark:text-zinc-400" dir="ltr">
                                    {{ $customer?->phone ?: ($customer?->email ?: '—') }}
                                </p>
                            </div>
                        </div>

                        <div class="relative mt-3 flex flex-wrap items-center gap-2">
                            @if($this->mySubscription?->plan)
                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-black text-amber-700 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20">
                                    <x-icon name="crown" class="size-3" />
                                    {{ $this->mySubscription->plan->name }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-full bg-zinc-100 px-2.5 py-1 text-[11px] font-bold text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                    بدون اشتراک فعال
                                </span>
                            @endif
                        </div>

                        {{-- کد آپدیت (کپی سریع) --}}
                        <div class="relative mt-3 flex items-center justify-between gap-2 rounded-xl bg-zinc-950 px-3 py-2 ring-1 ring-zinc-800" x-data="{ copied: false }">
                            <span class="min-w-0 truncate font-mono text-xs font-bold tracking-[0.12em] text-white" dir="ltr">{{ $customer?->update_code }}</span>
                            <button type="button"
                                    @click="
                                        navigator.clipboard?.writeText('{{ $customer?->update_code }}').catch(() => {});
                                        copied = true;
                                        window.dispatchEvent(new CustomEvent('toast', { detail: { message: 'کد آپدیت کپی شد.', type: 'success' } }));
                                        setTimeout(() => copied = false, 2000);
                                    "
                                    class="shrink-0 rounded-lg p-1.5 text-zinc-400 transition-colors hover:text-white"
                                    :class="copied ? 'text-emerald-400' : ''"
                                    aria-label="کپی کد آپدیت">
                                <x-icon name="copy" class="size-3.5" />
                            </button>
                        </div>
                    </div>

                    {{-- منوی پنل — موبایل: اسکرول افقی / دسکتاپ: ستون کامل --}}
                    <nav class="flex gap-1 overflow-x-auto border-t border-zinc-100 p-3 [scrollbar-width:none] dark:border-zinc-800 lg:flex-col lg:overflow-visible [&::-webkit-scrollbar]:hidden" aria-label="بخش‌های پنل">
                        {{-- داشبورد — اولین منو (Task 102) --}}
                        <button type="button" wire:click="switchTab('dashboard')" role="tab"
                                @class(['flex shrink-0 cursor-pointer items-center gap-2.5 whitespace-nowrap rounded-xl px-3.5 py-2.5 text-sm font-bold transition-all lg:w-full',
                                    $tab === 'dashboard' ? 'bg-brand-500/10 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : 'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100'])
                                aria-current="{{ $tab === 'dashboard' ? 'true' : 'false' }}">
                            <x-icon name="layout-dashboard" class="size-4.5" />
                            داشبورد
                        </button>
                        <button type="button" wire:click="switchTab('projects')" role="tab"
                                @class(['flex shrink-0 cursor-pointer items-center gap-2.5 whitespace-nowrap rounded-xl px-3.5 py-2.5 text-sm font-bold transition-all lg:w-full',
                                    $tab === 'projects' ? 'bg-brand-500/10 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : 'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100'])
                                aria-current="{{ $tab === 'projects' ? 'true' : 'false' }}">
                            <x-icon name="rocket" class="size-4.5" />
                            پروژه‌های من
                            @if($this->stats['products'])
                                <span class="rounded-full bg-brand-100 px-2 py-0.5 text-[11px] tabular-nums text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">{{ fa_num($this->stats['products']) }}</span>
                            @endif
                        </button>
                        <button type="button" wire:click="switchTab('templates')" role="tab"
                                @class(['flex shrink-0 cursor-pointer items-center gap-2.5 whitespace-nowrap rounded-xl px-3.5 py-2.5 text-sm font-bold transition-all lg:w-full',
                                    $tab === 'templates' ? 'bg-brand-500/10 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : 'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100'])
                                aria-current="{{ $tab === 'templates' ? 'true' : 'false' }}">
                            <x-icon name="layout-template" class="size-4.5" />
                            قالب‌های من
                            @if($this->stats['templates'])
                                <span class="rounded-full bg-brand-100 px-2 py-0.5 text-[11px] tabular-nums text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">{{ fa_num($this->stats['templates']) }}</span>
                            @endif
                        </button>
                        <button type="button" wire:click="switchTab('purchases')" role="tab"
                                @class(['flex shrink-0 cursor-pointer items-center gap-2.5 whitespace-nowrap rounded-xl px-3.5 py-2.5 text-sm font-bold transition-all lg:w-full',
                                    $tab === 'purchases' ? 'bg-brand-500/10 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : 'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100'])
                                aria-current="{{ $tab === 'purchases' ? 'true' : 'false' }}">
                            <x-icon name="package" class="size-4.5" />
                            پکیج‌های من
                            @if($this->purchases->total())
                                <span class="rounded-full bg-brand-100 px-2 py-0.5 text-[11px] tabular-nums text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">{{ fa_num($this->purchases->total()) }}</span>
                            @endif
                        </button>
                        <button type="button" wire:click="switchTab('subscriptions')" role="tab"
                                @class(['flex shrink-0 cursor-pointer items-center gap-2.5 whitespace-nowrap rounded-xl px-3.5 py-2.5 text-sm font-bold transition-all lg:w-full',
                                    $tab === 'subscriptions' ? 'bg-brand-500/10 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : 'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100'])
                                aria-current="{{ $tab === 'subscriptions' ? 'true' : 'false' }}">
                            <x-icon name="crown" class="size-4.5" />
                            اشتراک‌های من
                            @if($this->mySubscriptions->total())
                                <span class="rounded-full bg-brand-100 px-2 py-0.5 text-[11px] tabular-nums text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">{{ fa_num($this->mySubscriptions->total()) }}</span>
                            @endif
                        </button>
                        <button type="button" wire:click="switchTab('licenses')" role="tab"
                                @class(['flex shrink-0 cursor-pointer items-center gap-2.5 whitespace-nowrap rounded-xl px-3.5 py-2.5 text-sm font-bold transition-all lg:w-full',
                                    $tab === 'licenses' ? 'bg-brand-500/10 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : 'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100'])
                                aria-current="{{ $tab === 'licenses' ? 'true' : 'false' }}">
                            <x-icon name="shield-check" class="size-4.5" />
                            لایسنس‌ها
                            @if($this->stats['licenses_total'])
                                <span class="rounded-full bg-brand-100 px-2 py-0.5 text-[11px] tabular-nums text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">{{ fa_num($this->stats['licenses_total']) }}</span>
                            @endif
                        </button>
                        <button type="button" wire:click="switchTab('tickets')" role="tab"
                                @class(['flex shrink-0 cursor-pointer items-center gap-2.5 whitespace-nowrap rounded-xl px-3.5 py-2.5 text-sm font-bold transition-all lg:w-full',
                                    $tab === 'tickets' ? 'bg-brand-500/10 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : 'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100'])
                                aria-current="{{ $tab === 'tickets' ? 'true' : 'false' }}">
                            <x-icon name="message-circle" class="size-4.5" />
                            تیکت‌های پشتیبانی
                            @if($this->ticketsCount)
                                <span class="rounded-full bg-brand-100 px-2 py-0.5 text-[11px] tabular-nums text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">{{ fa_num($this->ticketsCount) }}</span>
                            @endif
                        </button>
                        <button type="button" wire:click="switchTab('info')" role="tab"
                                @class(['flex shrink-0 cursor-pointer items-center gap-2.5 whitespace-nowrap rounded-xl px-3.5 py-2.5 text-sm font-bold transition-all lg:w-full',
                                    $tab === 'info' ? 'bg-brand-500/10 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : 'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100'])
                                aria-current="{{ $tab === 'info' ? 'true' : 'false' }}">
                            <x-icon name="user-pen" class="size-4.5" />
                            مشخصات
                        </button>
                    </nav>

                    {{-- فروشگاه + خروج --}}
                    <div class="border-t border-zinc-100 p-3 dark:border-zinc-800">
                        <a href="{{ route('shop.home') }}" wire:navigate
                           class="flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-zinc-500 transition-colors hover:bg-zinc-100 hover:text-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100">
                            <x-icon name="store" class="size-4.5" />
                            فروشگاه
                        </a>
                        <button type="button" wire:click="logout"
                                class="mt-1 flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-rose-600 transition-colors hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10">
                            <x-icon name="log-out" class="size-4.5" />
                            خروج از حساب
                        </button>
                    </div>
                </div>
            </div>
        </aside>

        {{-- ==================== محتوای پنل ==================== --}}
        <div class="min-w-0 space-y-6 lg:col-span-3">

            {{-- بنر هشدار انقضای اشتراک (سراسری) --}}

    @if($notice = $this->subscriptionNotice)
        @php($expiringSoon = $notice['type'] === 'expiring')
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl p-4 ring-1 {{ $expiringSoon
                ? 'bg-amber-50 ring-amber-200 dark:bg-amber-500/10 dark:ring-amber-400/20'
                : 'bg-rose-50 ring-rose-200 dark:bg-rose-500/10 dark:ring-rose-400/20' }}">
            <p class="flex items-center gap-2 text-xs font-bold {{ $expiringSoon ? 'text-amber-800 dark:text-amber-300' : 'text-rose-800 dark:text-rose-300' }}">
                <x-icon name="alert-circle" class="size-4 shrink-0" />
                @if($expiringSoon)
                    @if($notice['days'] === 0)
                        اشتراک «{{ $notice['plan'] }}» شما امروز منقضی می‌شود — برای قطع نشدن خدمات همین امروز تمدید کنید.
                    @else
                        اشتراک «{{ $notice['plan'] }}» شما تا {{ fa_num($notice['days']) }} روز دیگر منقضی می‌شود — برای قطع نشدن خدمات تمدید کنید.
                    @endif
                @else
                    اشتراک شما منقضی شده است؛ برای ادامهٔ پشتیبانی و دسترسی‌ها، یک طرح جدید تهیه کنید.
                @endif
            </p>
            <a href="{{ route('shop.subscriptions') }}" wire:navigate>
                <x-btn variant="secondary" size="sm" icon="crown">{{ $expiringSoon ? 'تمدید اشتراک' : 'مشاهده طرح‌ها' }}</x-btn>
            </a>
        </div>
    @endif

            {{-- ==================== TAB: داشبورد (Task 102) ==================== --}}
            @if($tab === 'dashboard')
                <div class="space-y-6">

                    {{-- آمار حساب شما — Task 103: بالای داشبورد (درخواست کاربر) — پکیج، پروژه، قالب، لایسنس فعال، مجموع خرید، اشتراک فعال --}}
                    <section class="grid grid-cols-2 gap-4 sm:grid-cols-3" aria-label="آمار حساب شما">
                        <div class="card flex items-center gap-3 p-4 sm:gap-4 sm:p-5">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-brand-100 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                                <x-icon name="package" class="size-5.5" />
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">پکیج خریده‌شده</p>
                                <p class="text-xl font-black tabular-nums text-zinc-900 dark:text-zinc-50">{{ fa_num($this->stats['purchases']) }}</p>
                            </div>
                        </div>
                        <div class="card flex items-center gap-3 p-4 sm:gap-4 sm:p-5">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-violet-100 text-violet-600 dark:bg-violet-500/15 dark:text-violet-400">
                                <x-icon name="rocket" class="size-5.5" />
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">پروژهٔ خریده‌شده</p>
                                <p class="text-xl font-black tabular-nums text-zinc-900 dark:text-zinc-50">{{ fa_num($this->stats['products']) }}</p>
                            </div>
                        </div>
                        <div class="card flex items-center gap-3 p-4 sm:gap-4 sm:p-5">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">
                                <x-icon name="layout-template" class="size-5.5" />
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">قالب خریده‌شده</p>
                                <p class="text-xl font-black tabular-nums text-zinc-900 dark:text-zinc-50">{{ fa_num($this->stats['templates']) }}</p>
                            </div>
                        </div>
                        <div class="card flex items-center gap-3 p-4 sm:gap-4 sm:p-5">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                                <x-icon name="shield-check" class="size-5.5" />
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">لایسنس فعال</p>
                                <p class="text-xl font-black tabular-nums text-zinc-900 dark:text-zinc-50">{{ fa_num($this->stats['licenses']) }}</p>
                            </div>
                        </div>
                        <div class="card flex items-center gap-3 p-4 sm:gap-4 sm:p-5">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400">
                                <x-icon name="wallet" class="size-5.5" />
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">مجموع خرید <span class="text-[10px]">(پکیج + پروژه + قالب + اشتراک)</span></p>
                                <p class="text-xl font-black tabular-nums text-zinc-900 dark:text-zinc-50">{{ money($this->stats['spent']) }}</p>
                            </div>
                        </div>
                        {{-- کارت اشتراک فعال --}}
                        <div class="card flex items-center gap-3 p-4 sm:gap-4 sm:p-5">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                <x-icon name="crown" class="size-5.5" />
                            </span>
                            <div class="min-w-0">
                                @if($this->mySubscription)
                                    <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">اشتراک فعال</p>
                                    <p class="truncate text-sm font-black text-zinc-900 dark:text-zinc-50">{{ $this->mySubscription->plan?->name ?? 'اشتراک' }}</p>
                                    @if($this->mySubscription->effective_expires_at)
                                        @php($daysLeft = (int) floor(now()->diffInDays($this->mySubscription->effective_expires_at, false)))
                                        <p class="mt-0.5 truncate text-[11px] font-bold {{ $daysLeft <= 7 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                            {{ $daysLeft >= 0 ? fa_num($daysLeft).' روز باقی‌مانده' : 'منقضی شده' }}
                                        </p>
                                    @else
                                        <p class="mt-0.5 text-[11px] font-bold text-emerald-600 dark:text-emerald-400">بدون محدودیت زمان</p>
                                    @endif
                                @else
                                    <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">اشتراک فعال</p>
                                    <a href="{{ route('shop.subscriptions') }}" wire:navigate class="mt-0.5 inline-flex items-center gap-1 text-[11px] font-bold text-brand-600 hover:underline dark:text-brand-400">
                                        اشتراکی ندارید — مشاهده طرح‌ها
                                        <x-icon name="chevron-left" class="size-3" />
                                    </a>
                                @endif
                            </div>
                        </div>
                    </section>

    <section class="card overflow-hidden p-0" x-data="{ copied: false }" aria-labelledby="update-code-title">
        <div class="grid lg:grid-cols-5">

            {{-- جعبه کد (در RTL سمت راست؛ در موبایل بالای صفحه) --}}
            <div class="shop-hero relative flex flex-col justify-center gap-3.5 overflow-hidden p-5 sm:p-6 lg:col-span-2">
                <div class="pointer-events-none absolute inset-0 opacity-[0.07]" aria-hidden="true"
                     style="background-image: linear-gradient(#fff 1px, transparent 1px), linear-gradient(90deg, #fff 1px, transparent 1px); background-size: 28px 28px;"></div>
                <div class="shop-hero-glow pointer-events-none absolute -bottom-16 -start-14 size-44 rounded-full" aria-hidden="true"></div>

                <p class="relative mb-1.5 flex items-center gap-1.5 text-xs font-black text-white">
                    <x-icon name="sparkles" class="size-4" />
                    کد آپدیت اختصاصی شما
                </p>

                {{-- کادر کد + دکمه کپی --}}
                <div class="relative flex items-center gap-2 rounded-2xl bg-black/25 p-2.5 ring-1 ring-white/20 backdrop-blur-sm">
                    <code dir="ltr"
                          class="min-w-0 flex-1 select-all px-1.5 font-mono text-lg font-black tracking-[0.14em] text-white"
                          aria-label="کد آپدیت شما">{{ $customer?->update_code }}</code>

                    <button type="button" data-copy="{{ $customer?->update_code }}" aria-label="کپی کد آپدیت"
                            @click="
                                const done = () => {
                                    copied = true;
                                    window.dispatchEvent(new CustomEvent('toast', { detail: { message: 'کد آپدیت کپی شد؛ آن را در فروشگاه‌ساز خود وارد کنید.', type: 'success' } }));
                                    setTimeout(() => copied = false, 2200);
                                };
                                const fallback = () => {
                                    const ta = document.createElement('textarea');
                                    ta.value = $el.dataset.copy;
                                    ta.style.cssText = 'position:fixed;opacity:0';
                                    document.body.appendChild(ta);
                                    ta.select();
                                    try { document.execCommand('copy'); } catch (e) {}
                                    ta.remove();
                                    done();
                                };
                                (navigator.clipboard && navigator.clipboard.writeText)
                                    ? navigator.clipboard.writeText($el.dataset.copy).then(done, fallback)
                                    : fallback();
                            "
                            class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-xl px-3.5 py-2.5 text-xs font-black transition-all duration-150"
                            :class="copied ? 'bg-white text-emerald-700 shadow-sm' : 'bg-white/15 text-white hover:bg-white/25'">
                        <x-icon name="copy" class="size-4" x-show="!copied" />
                        <x-icon name="check" class="size-4" x-show="copied" x-cloak />
                        <span x-text="copied ? 'کپی شد!' : 'کپی کد'">کپی کد</span>
                    </button>
                </div>

                <p class="relative mt-2 flex items-start gap-1.5 text-[11px] leading-5 text-teal-50/80">
                    <x-icon name="shield-check" class="mt-0.5 size-3.5 shrink-0" />
                    این کد کلید حساب شماست؛ فقط در فروشگاه‌ساز خودتان واردش کنید و در اختیار دیگران نگذارید.
                </p>
            </div>

            {{-- راهنمای ساده: این کد چه‌کار می‌کند؟ --}}
            <div class="space-y-4 p-5 sm:p-6 lg:col-span-3">
                <div class="flex items-center gap-3">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-brand-100 text-brand-600 ring-1 ring-brand-500/20 dark:bg-brand-500/15 dark:text-brand-400 dark:ring-brand-400/20">
                        <x-icon name="plug" class="size-5.5" />
                    </span>
                    <div class="min-w-0">
                        <h2 id="update-code-title" class="text-base font-black text-zinc-900 dark:text-zinc-50">
                            فروشگاه‌ساز خود را به این مرکز وصل کنید
                        </h2>
                        <p class="mt-0.5 text-xs leading-5 text-zinc-500 dark:text-zinc-400">
                            همه‌چیز با همین یک کد انجام می‌شود — پکیج، قالب و لایسنس.
                        </p>
                    </div>
                </div>

                <ol class="grid gap-3 sm:grid-cols-3">
                    <li class="rounded-2xl bg-zinc-50 p-3.5 ring-1 ring-zinc-200/70 dark:bg-zinc-800/50 dark:ring-zinc-700/50">
                        <span class="flex size-7 items-center justify-center rounded-xl bg-brand-500/15 text-sm font-black text-brand-600 dark:text-brand-400" aria-hidden="true">۱</span>
                        <p class="mt-2.5 text-xs font-black text-zinc-800 dark:text-zinc-100">کد را در فروشگاه بگذارید</p>
                        <p class="mt-1 text-[11px] leading-5 text-zinc-500 dark:text-zinc-400">
                            در پنل فروشگاه‌ساز خود، بخش افزونه‌ها را باز کنید و این کد را در کادر «کد آپدیت» وارد کنید.
                        </p>
                    </li>
                    <li class="rounded-2xl bg-zinc-50 p-3.5 ring-1 ring-zinc-200/70 dark:bg-zinc-800/50 dark:ring-zinc-700/50">
                        <span class="flex size-7 items-center justify-center rounded-xl bg-brand-500/15 text-sm font-black text-brand-600 dark:text-brand-400" aria-hidden="true">۲</span>
                        <p class="mt-2.5 text-xs font-black text-zinc-800 dark:text-zinc-100">خریدها به همین کد وصل می‌شود</p>
                        <p class="mt-1 text-[11px] leading-5 text-zinc-500 dark:text-zinc-400">
                            هر پکیج و قالبی که از اینجا بخرید روی همین کد ثبت می‌شود و بلافاصله در سایت شما دیده می‌شود.
                        </p>
                    </li>
                    <li class="rounded-2xl bg-zinc-50 p-3.5 ring-1 ring-zinc-200/70 dark:bg-zinc-800/50 dark:ring-zinc-700/50">
                        <span class="flex size-7 items-center justify-center rounded-xl bg-brand-500/15 text-sm font-black text-brand-600 dark:text-brand-400" aria-hidden="true">۳</span>
                        <p class="mt-2.5 text-xs font-black text-zinc-800 dark:text-zinc-100">یک کلیک تا نصب</p>
                        <p class="mt-1 text-[11px] leading-5 text-zinc-500 dark:text-zinc-400">
                            از همان‌جا پکیج یا قالب دلخواه را نصب و به‌روزرسانی کنید؛ دانلود دستی فایل لازم نیست.
                        </p>
                    </li>
                </ol>
            </div>

        </div>
    </section>
    @if($this->licensePublicKey)
        @php($pk = $this->licensePublicKey)
        <section class="card overflow-hidden p-0" x-data="{ copied: false }" aria-labelledby="public-key-title">
            <div class="grid lg:grid-cols-5">

                {{-- پنل کلید: نمایش کلید عمومی + دکمهٔ «کپی کلید» داخل فیلد (مثل کادر کد آپدیت) --}}
                <div class="relative flex flex-col justify-center gap-3.5 overflow-hidden bg-zinc-900 p-5 sm:p-6 lg:col-span-2 dark:bg-black/40">
                    <div class="pointer-events-none absolute inset-0 opacity-[0.06]" aria-hidden="true"
                         style="background-image: linear-gradient(#fff 1px, transparent 1px), linear-gradient(90deg, #fff 1px, transparent 1px); background-size: 28px 28px;"></div>

                    <p class="relative mb-1.5 flex items-center gap-1.5 text-xs font-black text-white">
                        <x-icon name="key" class="size-4 text-brand-400" />
                        کلید عمومی لایسنس
                    </p>

                    {{-- کادر کلید + دکمهٔ کپی داخل آن — کلید عمومی راز نیست و نمایش داده می‌شود --}}
                    <div class="relative flex items-center gap-2 rounded-2xl bg-black/40 p-2.5 ring-1 ring-white/15">
                        <code dir="ltr"
                              class="max-h-40 min-w-0 flex-1 select-all overflow-y-auto px-1.5 py-1 font-mono text-[11px] font-bold leading-5 break-all text-zinc-200"
                              aria-label="کلید عمومی لایسنس">{{ $pk['public_key'] }}</code>

                        <button type="button" aria-label="کپی کلید عمومی"
                                @click="
                                    const text = await $wire.publicKeyForCopy('raw');
                                    if (!text) return;
                                    const done = () => {
                                        copied = true;
                                        window.dispatchEvent(new CustomEvent('toast', { detail: { message: 'کلید عمومی کپی شد؛ آن را در تنظیمات برنامه‌نویس فروشگاه خود بچسبانید.', type: 'success' } }));
                                        setTimeout(() => copied = false, 2200);
                                    };
                                    const fallback = () => {
                                        const ta = document.createElement('textarea');
                                        ta.value = text;
                                        ta.style.cssText = 'position:fixed;opacity:0';
                                        document.body.appendChild(ta);
                                        ta.select();
                                        try { document.execCommand('copy'); } catch (e) {}
                                        ta.remove();
                                        done();
                                    };
                                    (navigator.clipboard && navigator.clipboard.writeText)
                                        ? navigator.clipboard.writeText(text).then(done, fallback)
                                        : fallback();
                                "
                                class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-xl px-3.5 py-2.5 text-xs font-black transition-all duration-150"
                                :class="copied ? 'bg-white text-emerald-700 shadow-sm' : 'bg-white/15 text-white hover:bg-white/25'">
                            <x-icon name="copy" class="size-4" x-show="!copied" />
                            <x-icon name="check" class="size-4" x-show="copied" x-cloak />
                            <span x-text="copied ? 'کپی شد!' : 'کپی کلید'">کپی کلید</span>
                        </button>
                    </div>

                    <p class="relative mt-2 flex items-start gap-1.5 text-[11px] leading-5 text-zinc-400">
                        <x-icon name="shield-check" class="mt-0.5 size-3.5 shrink-0 text-brand-400" />
                        این کلید «عمومی» است و راز محسوب نمی‌شود؛ در صورت تعویض کلید از همین جا کپی کنید و نسخهٔ جدید را دوباره در فروشگاه خود تنظیم کنید.
                    </p>
                </div>

                {{-- راهنمای سه‌قدمی --}}
                <div class="space-y-4 p-5 sm:p-6 lg:col-span-3">
                    <div class="flex items-center gap-3">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-brand-100 text-brand-600 ring-1 ring-brand-500/20 dark:bg-brand-500/15 dark:text-brand-400 dark:ring-brand-400/20">
                            <x-icon name="shield-check" class="size-5.5" />
                        </span>
                        <div class="min-w-0">
                            <h2 id="public-key-title" class="text-base font-black text-zinc-900 dark:text-zinc-50">
                                کلید عمومی را هم در فروشگاه خود تنظیم کنید
                            </h2>
                            <p class="mt-0.5 text-xs leading-5 text-zinc-500 dark:text-zinc-400">
                                علاوه بر کد آپدیت، این کلید هم لازم است — بدون آن پکیج‌ها و قالب‌ها فعال نمی‌شوند.
                            </p>
                        </div>
                    </div>

                    <ol class="grid gap-3 sm:grid-cols-3">
                        <li class="rounded-2xl bg-zinc-50 p-3.5 ring-1 ring-zinc-200/70 dark:bg-zinc-800/50 dark:ring-zinc-700/50">
                            <span class="flex size-7 items-center justify-center rounded-xl bg-brand-500/15 text-sm font-black text-brand-600 dark:text-brand-400" aria-hidden="true">۱</span>
                            <p class="mt-2.5 text-xs font-black text-zinc-800 dark:text-zinc-100">کلید را کپی کنید</p>
                            <p class="mt-1 text-[11px] leading-5 text-zinc-500 dark:text-zinc-400">
                                با دکمه‌های کنار، «کپی کلید» کلید عمومی را کپی کنید.
                            </p>
                        </li>
                        <li class="rounded-2xl bg-zinc-50 p-3.5 ring-1 ring-zinc-200/70 dark:bg-zinc-800/50 dark:ring-zinc-700/50">
                            <span class="flex size-7 items-center justify-center rounded-xl bg-brand-500/15 text-sm font-black text-brand-600 dark:text-brand-400" aria-hidden="true">۲</span>
                            <p class="mt-2.5 text-xs font-black text-zinc-800 dark:text-zinc-100">کلید عمومی را در فروشگاه بگذارید</p>
                            <p class="mt-1 text-[11px] leading-5 text-zinc-500 dark:text-zinc-400">
                                در تنظیمات «برنامه‌نویس» پروژهٔ فروشگاه خود، این کلید عمومی را در فیلد مخصوص آن قرار دهید (متغیر <span class="font-mono text-[10px] font-bold" dir="ltr">PACKAGE_LICENSE_PUBLIC_KEY</span>).
                            </p>
                        </li>
                        <li class="rounded-2xl bg-zinc-50 p-3.5 ring-1 ring-zinc-200/70 dark:bg-zinc-800/50 dark:ring-zinc-700/50">
                            <span class="flex size-7 items-center justify-center rounded-xl bg-brand-500/15 text-sm font-black text-brand-600 dark:text-brand-400" aria-hidden="true">۳</span>
                            <p class="mt-2.5 text-xs font-black text-zinc-800 dark:text-zinc-100">کش پیکربندی را پاک کنید</p>
                            <p class="mt-1 text-[11px] leading-5 text-zinc-500 dark:text-zinc-400">
                                پس از ذخیرهٔ کلید، در همان تنظیمات دکمهٔ «پاک‌سازی کش پیکربندی» را بزنید تا کلید جدید اعمال شود.
                            </p>
                        </li>
                    </ol>

                    <p class="flex items-start gap-2 rounded-2xl bg-amber-50 p-3.5 text-[11px] leading-5 text-amber-800 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20">
                        <x-icon name="alert-circle" class="mt-0.5 size-4 shrink-0" />
                        بدون این کلید، فروشگاه شما امضای پکیج‌ها را تأیید نمی‌کند و نصب یا به‌روزرسانی متوقف می‌ماند.
                        اگر گام‌ها برایتان مبهم است، از تب «تیکت‌های پشتیبانی» راهنمایی بگیرید.
                    </p>
                </div>

            </div>
        </section>
    @endif

                </div>
            @endif


            {{-- ==================== TAB: پروژه‌های من (Task 102) ==================== --}}
            @if($tab === 'projects')
                @if($this->productPurchases->count())
                    <div class="space-y-4">
                        @foreach($this->productPurchases as $purchase)
                            <div wire:key="pp-{{ $purchase->id }}" class="card flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:p-5">
                                <div class="h-24 w-full shrink-0 overflow-hidden rounded-xl bg-zinc-100 sm:h-20 sm:w-32 dark:bg-zinc-800">
                                    <img src="{{ $purchase->product->thumbnail_url }}" alt="{{ $purchase->product->name }}"
                                         loading="lazy" decoding="async"
                                         class="size-full object-cover" onerror="this.style.display='none';this.parentElement.classList.add('shop-thumb')">
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('shop.product', $purchase->product->slug) }}" wire:navigate
                                           class="text-sm font-black text-zinc-900 transition-colors hover:text-brand-600 dark:text-zinc-50">
                                            {{ $purchase->product->name }}
                                        </a>
                                        <x-badge variant="success" icon="shield-check">خرید موفق</x-badge>
                                    </div>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-zinc-500 dark:text-zinc-400">
                                        @if($purchase->version)
                                            <span class="font-mono" dir="ltr">v{{ $purchase->version->version }}</span>
                                        @endif
                                        <span class="inline-flex items-center gap-1"><x-icon name="calendar" class="size-3.5" /> {{ verta_date($purchase->paid_at) }}</span>
                                        @if($purchase->amount > 0)
                                            <span class="inline-flex items-center gap-1 tabular-nums">{{ money($purchase->amount) }}</span>
                                        @else
                                            <span class="text-emerald-600 dark:text-emerald-400">رایگان</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex shrink-0 items-center gap-2">
                                    <a href="{{ route('shop.product', $purchase->product->slug) }}" wire:navigate>
                                        <x-btn variant="secondary" size="sm" icon="external-link">صفحه پروژه</x-btn>
                                    </a>
                                    <x-btn variant="primary" size="sm" icon="download" wire:click="downloadProduct({{ $purchase->id }})" :loading="true">
                                        دانلود
                                    </x-btn>
                                </div>
                            </div>
                        @endforeach

                        <div>{{ $this->productPurchases->links() }}</div>
                    </div>
                @else
                    <div class="card">
                        <x-empty icon="rocket" title="هنوز پروژه‌ای نخریده‌اید"
                                 description="پروژه‌های آماده را از فروشگاه ببینید؛ پس از خرید، فایل پروژه همیشه از همین بخش قابل دانلود است.">
                            <a href="{{ route('shop.products') }}" wire:navigate>
                                <x-btn variant="soft" size="sm" icon="store">مشاهده پروژه‌های آماده</x-btn>
                            </a>
                        </x-empty>
                    </div>
                @endif

            {{-- ==================== TAB: قالب‌های من (Task 102 — فقط نمایش) ==================== --}}
            @elseif($tab === 'templates')
                @if($this->templatePurchases->count())
                    <div class="space-y-4">
                        @foreach($this->templatePurchases as $purchase)
                            <div wire:key="tp-{{ $purchase->id }}" class="card overflow-hidden p-0">
                                <div class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:p-5">
                                    <div class="h-24 w-full shrink-0 overflow-hidden rounded-xl bg-zinc-100 sm:h-20 sm:w-32 dark:bg-zinc-800">
                                        <img src="{{ $purchase->template->thumbnail_url }}" alt="{{ $purchase->template->name }}"
                                             loading="lazy" decoding="async"
                                             class="size-full object-cover" onerror="this.style.display='none';this.parentElement.classList.add('shop-thumb')">
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a href="{{ route('shop.template', $purchase->template->slug) }}" wire:navigate
                                               class="text-sm font-black text-zinc-900 transition-colors hover:text-brand-600 dark:text-zinc-50">
                                                {{ $purchase->template->name }}
                                            </a>
                                            @if($purchase->purchase_type === \App\Models\TemplatePurchase::TYPE_EXCLUSIVE)
                                                <x-badge variant="violet" icon="crown">اختصاصی</x-badge>
                                            @endif
                                            <x-badge variant="neutral" icon="receipt">{{ $purchase->isPaid() ? 'خرید موفق' : (\App\Models\TemplatePurchase::STATUS_LABELS[$purchase->status] ?? $purchase->status) }}</x-badge>
                                        </div>
                                        <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-zinc-500 dark:text-zinc-400">
                                            @if($purchase->version)
                                                <span class="font-mono" dir="ltr">v{{ $purchase->version->version }}</span>
                                            @endif
                                            <span class="inline-flex items-center gap-1"><x-icon name="calendar" class="size-3.5" /> {{ verta_date($purchase->paid_at) }}</span>
                                            @if($purchase->amount > 0)
                                                <span class="inline-flex items-center gap-1 tabular-nums">{{ money($purchase->amount) }}</span>
                                            @else
                                                <span class="text-emerald-600 dark:text-emerald-400">رایگان</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex shrink-0 items-center gap-2">
                                        <a href="{{ route('shop.template', $purchase->template->slug) }}" wire:navigate>
                                            <x-btn variant="secondary" size="sm" icon="external-link">صفحه قالب</x-btn>
                                        </a>
                                    </div>
                                </div>

                                {{-- راهنمای نصب — دانلود مستقیم از پنل وجود ندارد --}}
                                <div class="border-t border-zinc-100 bg-zinc-50/60 px-4 py-3 sm:px-5 dark:border-zinc-800 dark:bg-zinc-800/30">
                                    @if($purchase->template?->site_download_disabled)
                                        <p class="flex items-start gap-2 text-[11px] font-black leading-5 text-amber-800 dark:text-amber-300">
                                            <x-icon name="shield-off" class="mt-0.5 size-3.5 shrink-0" />
                                            {{ $purchase->template->siteDownloadBlockMessage() }}
                                        </p>
                                    @else
                                        <p class="flex items-start gap-2 text-[11px] leading-5 text-zinc-500 dark:text-zinc-400">
                                            <x-icon name="info" class="mt-0.5 size-3.5 shrink-0 text-brand-500" />
                                            این قالب از طریق کد آپدیت در پروژهٔ شما نصب و به‌روزرسانی می‌شود — دانلود مستقیم فایل از پنل وجود ندارد.
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endforeach

                        <div>{{ $this->templatePurchases->links() }}</div>
                    </div>
                @else
                    <div class="card">
                        <x-empty icon="layout-template" title="هنوز قالبی نخریده‌اید"
                                 description="قالب‌های آمادهٔ فروشگاه را ببینید؛ قالب‌های خریده‌شدهٔ شما همین‌جا برای نصب در پروژه نمایش داده می‌شوند.">
                            <a href="{{ route('shop.templates') }}" wire:navigate>
                                <x-btn variant="soft" size="sm" icon="store">مشاهده قالب‌های آماده</x-btn>
                            </a>
                        </x-empty>
                    </div>
                @endif
            @endif

    {{-- ==================== TAB: پکیج‌های من ==================== --}}
    @if($tab === 'purchases')
        @if($this->purchases->count() || $this->subscriptionBundles->isNotEmpty())
            <div class="space-y-4">

                {{-- --- خریدهای مستقیم پکیج --- --}}
                @if($this->purchases->count())
                    <div class="space-y-4">
                        @foreach($this->purchases as $purchase)
                            @php($license = \App\Models\PackageLicense::query()
                                ->where('customer_id', $customer->id)
                                ->where('package_id', $purchase->package_id)
                                ->where('status', \App\Models\PackageLicense::STATUS_ACTIVE)
                                ->latest('id')->first())
                            <div wire:key="purchase-{{ $purchase->id }}" class="card flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:p-5">
                                {{-- thumbnail --}}
                                <div class="h-24 w-full shrink-0 overflow-hidden rounded-xl bg-zinc-100 sm:h-20 sm:w-32 dark:bg-zinc-800">
                                    <img src="{{ $purchase->package->thumbnail_url }}" alt="{{ $purchase->package->name ?: 'تصویر پکیج' }}"
                                         width="640" height="400" loading="lazy" decoding="async"
                                         class="size-full object-cover" onerror="this.style.display='none';this.parentElement.classList.add('shop-thumb')">
                                </div>

                                {{-- info --}}
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('shop.package', $purchase->package->slug) }}" wire:navigate
                                           class="text-sm font-black text-zinc-900 transition-colors hover:text-brand-600 dark:text-zinc-50">
                                            {{ $purchase->package->name }}
                                        </a>
                                        @if($license)
                                            <x-badge variant="success" icon="shield-check">لایسنس فعال</x-badge>
                                        @elseif($purchase->isReserved())
                                            {{-- Task 87 — خرید رزروشده: فعال‌سازی خودکار پس از پایان دورهٔ فعلی --}}
                                            <x-badge variant="violet" icon="clock">رزروشده — فعال‌سازی خودکار {{ $purchase->reserved_activate_at ? verta_date($purchase->reserved_activate_at, 'Y/m/d') : '' }}</x-badge>
                                        @else
                                            <x-badge variant="neutral" icon="receipt">خرید موفق</x-badge>
                                        @endif
                                    </div>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-zinc-500 dark:text-zinc-400">
                                        @if($purchase->version)
                                            <span class="font-mono" dir="ltr">v{{ $purchase->version->version }}</span>
                                        @endif
                                        @if($purchase->pricingPlan)
                                            <span class="inline-flex items-center gap-1"><x-icon name="layers" class="size-3.5" /> {{ $purchase->pricingPlan->name }}</span>
                                        @endif
                                        <span class="inline-flex items-center gap-1"><x-icon name="calendar" class="size-3.5" /> {{ verta_date($purchase->paid_at) }}</span>
                                        @if($purchase->amount > 0)
                                            <span class="inline-flex items-center gap-1 tabular-nums">{{ money($purchase->amount) }}</span>
                                        @else
                                            <span class="text-emerald-600 dark:text-emerald-400">رایگان</span>
                                        @endif
                                    </div>
                                    @if($license?->expires_at)
                                        <p class="mt-1 inline-flex items-center gap-1 text-xs text-zinc-400">
                                            <x-icon name="calendar-clock" class="size-3.5" />
                                            اعتبار تا {{ verta_date($license->expires_at) }}
                                        </p>
                                    @endif
                                </div>

                                {{-- actions --}}
                                <div class="flex shrink-0 items-center gap-2">
                                    <a href="{{ route('shop.package', $purchase->package->slug) }}" wire:navigate>
                                        <x-btn variant="secondary" size="sm" icon="external-link">صفحه پکیج</x-btn>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div>{{ $this->purchases->links() }}</div>
                @endif

                {{-- --- Task 96 — پکیج‌های همراه اشتراک (به واسطهٔ اشتراک) --- --}}
                @foreach($this->subscriptionBundles as $bundle)
                    <div wire:key="bundle-{{ $bundle['subscription']->id }}" class="card overflow-hidden p-0 ring-1 ring-amber-200/70 dark:ring-amber-400/20">
                        {{-- سربرگ بخش: این پکیج‌ها به واسطهٔ اشتراک فعال شده‌اند --}}
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 bg-amber-50/70 px-4 py-3 sm:px-5 dark:border-amber-400/10 dark:bg-amber-500/10">
                            <p class="flex flex-wrap items-center gap-2 text-xs font-black text-amber-800 dark:text-amber-300">
                                <x-icon name="crown" class="size-4" />
                                همراه اشتراک «{{ $bundle['subscription']->plan?->name ?? 'اشتراک' }}»
                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] text-amber-700 dark:bg-amber-400/15 dark:text-amber-300">
                                    {{ fa_num($bundle['packages']->count()) }} پکیج رایگان
                                </span>
                            </p>
                            @if($bundle['subscription']->effective_expires_at)
                                <p class="flex items-center gap-1 text-[11px] text-amber-700/80 dark:text-amber-300/70">
                                    <x-icon name="calendar-clock" class="size-3.5" />
                                    تا {{ verta_date($bundle['subscription']->effective_expires_at) }} همراه شماست
                                </p>
                            @endif
                        </div>

                        <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                            @foreach($bundle['packages'] as $package)
                                {{-- تک‌خطی php-directive — بدون بلوک انتهایی (گاتچای ترکیب با storePhpBlocks بلید) --}}
                                @php($fm = (int) ($package->pivot->free_months ?? 1))
                                @php($bundleLicense = \App\Models\PackageLicense::query()->where('customer_id', $customer->id)->where('package_id', $package->id)->where('subscription_id', $bundle['subscription']->id)->where('status', \App\Models\PackageLicense::STATUS_ACTIVE)->latest('id')->first())
                                <div wire:key="bundle-{{ $bundle['subscription']->id }}-pkg-{{ $package->id }}"
                                     class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:p-5">
                                    <div class="h-24 w-full shrink-0 overflow-hidden rounded-xl bg-zinc-100 sm:h-20 sm:w-32 dark:bg-zinc-800">
                                        <img src="{{ $package->thumbnail_url }}" alt="{{ $package->name ?: 'تصویر پکیج' }}"
                                             width="640" height="400" loading="lazy" decoding="async"
                                             class="size-full object-cover" onerror="this.style.display='none';this.parentElement.classList.add('shop-thumb')">
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a href="{{ route('shop.package', $package->slug) }}" wire:navigate
                                               class="text-sm font-black text-zinc-900 transition-colors hover:text-brand-600 dark:text-zinc-50">
                                                {{ $package->name }}
                                            </a>
                                            @if($bundleLicense)
                                                <x-badge variant="success" icon="shield-check">لایسنس فعال</x-badge>
                                            @endif
                                            <x-badge variant="warning" icon="crown">به واسطهٔ اشتراک</x-badge>
                                        </div>
                                        <p class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-zinc-500 dark:text-zinc-400">
                                            <span class="inline-flex items-center gap-1">
                                                <x-icon name="gift" class="size-3.5 text-amber-500" />
                                                این پکیج به واسطهٔ اشتراک «{{ $bundle['subscription']->plan?->name ?? 'اشتراک' }}» برای شما فعال شده است
                                            </span>
                                        </p>
                                        <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-zinc-400">
                                            @if($fm === 0)
                                                <span class="font-bold text-emerald-600 dark:text-emerald-400">دسترسی نامحدود</span>
                                            @else
                                                <span>{{ fa_num($fm) }} ماه رایگان</span>
                                            @endif
                                            @if($bundleLicense?->expires_at)
                                                <span class="inline-flex items-center gap-1">
                                                    <x-icon name="calendar-clock" class="size-3.5" />
                                                    اعتبار تا {{ verta_date($bundleLicense->expires_at) }}
                                                </span>
                                            @endif
                                        </p>
                                    </div>

                                    <div class="flex shrink-0 items-center gap-2">
                                        <a href="{{ route('shop.package', $package->slug) }}" wire:navigate>
                                            <x-btn variant="secondary" size="sm" icon="external-link">صفحه پکیج</x-btn>
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                {{-- راهنمای نصب: مشتری پکیج را مستقیم دانلود نمی‌کند؛ با کد آپدیت در فروشگاه خودش نصب می‌کند --}}
                <div class="flex items-start gap-3 rounded-2xl bg-brand-50 p-4 ring-1 ring-brand-100 dark:bg-brand-500/10 dark:ring-brand-400/20">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-white text-brand-600 shadow-xs dark:bg-zinc-900 dark:text-brand-400">
                        <x-icon name="info" class="size-4.5" />
                    </span>
                    <p class="text-xs leading-6 text-brand-800/90 dark:text-brand-200/80">
                        دانلود مستقیم فایل پکیج‌ها ممکن نیست؛ برای نصب، در افزونه/فروشگاه ساز خود
                        <span class="font-black">کد آپدیت</span>
                        (<span class="font-mono font-bold" dir="ltr">{{ $customer->update_code }}</span>) را وارد کنید و
                        پکیج خریداری‌شده به‌صورت خودکار نصب و به‌روزرسانی می‌شود.
                    </p>
                </div>
            </div>
        @else
            <div class="card">
                <x-empty icon="package" title="هنوز پکیجی نخریده‌اید"
                         description="از فروشگاه پکیج موردنظرتان را تهیه کنید تا با کد آپدیت، در فروشگاه ساز شما قابل نصب باشد. با خرید طرح اشتراک، پکیج‌های رایگانِ همراهِ طرح هم به‌صورت خودکار همین‌جا فعال می‌شوند.">
                    <a href="{{ route('shop.home') }}" wire:navigate>
                        <x-btn variant="soft" size="sm" icon="store">رفتن به فروشگاه</x-btn>
                    </a>
                </x-empty>
            </div>
        @endif

    {{-- ==================== TAB: اشتراک‌های من (Task 96) ==================== --}}
    @elseif($tab === 'subscriptions')

        {{-- --- سفارش‌های پرداخت‌شده که هنوز اشتراکشان صادر نشده (در انتظار تأیید مدیر) --- --}}
        @if($this->pendingSubscriptionOrders->isNotEmpty())
            <div class="space-y-3">
                @foreach($this->pendingSubscriptionOrders as $order)
                    <div wire:key="pending-order-{{ $order->id }}"
                         class="card flex flex-wrap items-center justify-between gap-3 border-s-4 border-s-amber-400 p-4 sm:p-5">
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-2 text-sm font-black text-zinc-900 dark:text-zinc-50">
                                <x-icon name="crown" class="size-4 text-amber-500" />
                                خرید اشتراک «{{ $order->plan_name }}»
                                <x-badge variant="warning" icon="clock">در انتظار تأیید مدیر</x-badge>
                            </p>
                            <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-zinc-500 dark:text-zinc-400">
                                <span class="inline-flex items-center gap-1"><x-icon name="calendar" class="size-3.5" /> {{ verta_date($order->paid_at) }}</span>
                                <span class="inline-flex items-center gap-1 tabular-nums">{{ money($order->final_amount) }}</span>
                                <span class="inline-flex items-center gap-1">{{ $order->duration_label }}</span>
                            </p>
                            <p class="mt-1.5 text-[11px] leading-5 text-zinc-400">
                                پرداخت شما با موفقیت انجام شده؛ پس از تأیید مدیر، اشتراک فعال شده و همین‌جا نمایش داده می‌شود.
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if($this->mySubscriptions->count())
            <div class="space-y-4">
                @foreach($this->mySubscriptions as $subscription)
                    {{-- نکته: فقط تک‌خطیِ دایرکتیو php — ترکیب تک‌خطی با بلوک چندخطی php در یک فایل،
                         storePhpBlocks بلید را از اولین تگ تا اولین بسته‌شدن می‌بلعد و کامپایل را خراب می‌کند --}}
                    @php($reserved = $subscription->isReserved())
                    @php($expired = $subscription->isExpired())
                    @php($isActive = $subscription->status === 'active' && ! $expired && ! $reserved)
                    @php($expiresAt = $subscription->effective_expires_at)
                    @php($daysLeft = $expiresAt ? (int) floor(now()->diffInDays($expiresAt, false)) : null)
                    @php($totalDays = ($subscription->start_date && $subscription->end_date) ? max(1, (int) abs($subscription->start_date->diffInDays($subscription->end_date))) : null)
                    @php($progress = ($isActive && $expiresAt && $totalDays) ? max(0, min(100, (int) round(max(0, (int) abs(now()->diffInDays($subscription->start_date))) / $totalDays * 100))) : null)
                    @php($bundlePackages = $subscription->effectivePackages())
                    <div wire:key="sub-{{ $subscription->id }}" class="card overflow-hidden p-0">
                        {{-- سربرگ کارت --}}
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-100 px-4 py-3 sm:px-5 dark:border-zinc-800">
                            <p class="flex flex-wrap items-center gap-2 text-sm font-black text-zinc-900 dark:text-zinc-50">
                                <span class="flex size-8 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                                    <x-icon name="crown" class="size-4" />
                                </span>
                                {{ $subscription->plan?->name ?? $subscription->order?->meta['plan']['name'] ?? 'اشتراک' }}
                            </p>
                            @if($reserved)
                                <x-badge variant="violet" icon="clock">رزروشده — فعال‌سازی خودکار {{ $subscription->reserved_activate_at ? verta_date($subscription->reserved_activate_at) : '' }}</x-badge>
                            @elseif($isActive)
                                <x-badge variant="success" icon="shield-check">فعال</x-badge>
                            @elseif($expired)
                                <x-badge variant="warning" icon="clock">منقضی‌شده</x-badge>
                            @else
                                <x-badge variant="neutral" icon="clock">{{ $subscription->status }}</x-badge>
                            @endif
                        </div>

                        {{-- بدنه --}}
                        <div class="grid gap-4 p-4 sm:p-5 sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <p class="text-[11px] font-bold text-zinc-400">پروژه</p>
                                <p class="mt-1 text-xs font-black text-zinc-800 dark:text-zinc-100">
                                    {{ $subscription->project?->name ?? '—' }}
                                </p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold text-zinc-400">مدت اعتبار</p>
                                <p class="mt-1 text-xs font-black text-zinc-800 dark:text-zinc-100">
                                    {{ $subscription->order?->duration_label ?? ($subscription->plan?->duration_months ? fa_num($subscription->plan->duration_months).' ماه' : '—') }}
                                </p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold text-zinc-400">بازهٔ اعتبار</p>
                                <p class="mt-1 text-xs font-bold tabular-nums text-zinc-700 dark:text-zinc-200">
                                    @if($subscription->start_date)
                                        {{ verta_date($subscription->start_date) }}
                                        @if($expiresAt)
                                            تا {{ verta_date($expiresAt) }}
                                        @else
                                            — بدون محدودیت
                                        @endif
                                    @elseif($reserved && $subscription->reserved_activate_at)
                                        فعال‌سازی از {{ verta_date($subscription->reserved_activate_at) }}
                                    @else
                                        —
                                    @endif
                                </p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold text-zinc-400">مبلغ پرداختی</p>
                                <p class="mt-1 text-xs font-black tabular-nums text-zinc-800 dark:text-zinc-100">
                                    {{ money((float) $subscription->final_amount) }}
                                </p>
                            </div>
                        </div>

                        {{-- وضعیت زمانی + نوار پیشرفت --}}
                        @if($isActive && $expiresAt && $daysLeft !== null)
                            <div class="px-4 pb-4 sm:px-5">
                                <div class="mb-1.5 flex items-center justify-between text-[11px] font-bold">
                                    <span class="text-zinc-500 dark:text-zinc-400">
                                        {{ $daysLeft >= 0 ? fa_num($daysLeft).' روز باقی‌مانده' : 'منقضی شده' }}
                                    </span>
                                    <span class="tabular-nums text-zinc-400">{{ verta_date($expiresAt) }}</span>
                                </div>
                                @if($progress !== null)
                                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800" role="progressbar"
                                         aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100" aria-label="پیشرفت دورهٔ اشتراک">
                                        <div class="h-full rounded-full {{ $daysLeft <= 7 ? 'bg-amber-500' : 'bg-brand-500' }}" style="width: {{ $progress }}%"></div>
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- پکیج‌های همراه این اشتراک --}}
                        @if($bundlePackages->isNotEmpty())
                            <div class="flex flex-wrap items-center gap-2 border-t border-zinc-100 bg-zinc-50/60 px-4 py-3 sm:px-5 dark:border-zinc-800 dark:bg-zinc-800/30">
                                <span class="inline-flex items-center gap-1 text-[11px] font-black text-zinc-500 dark:text-zinc-400">
                                    <x-icon name="gift" class="size-3.5 text-amber-500" />
                                    پکیج‌های همراه ({{ fa_num($bundlePackages->count()) }}):
                                </span>
                                @foreach($bundlePackages as $package)
                                    <a href="{{ route('shop.package', $package->slug) }}" wire:navigate
                                       class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-700 ring-1 ring-amber-200 transition-colors hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20">
                                        {{ $package->name }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach

                <div>{{ $this->mySubscriptions->links() }}</div>
            </div>
        @elseif($this->pendingSubscriptionOrders->isEmpty())
            <div class="card">
                <x-empty icon="crown"
                         title="هنوز اشتراکی نخریده‌اید"
                         description="با خرید طرح اشتراک، پشتیبانی تیکتی و پکیج‌های رایگانِ همراهِ طرح برای شما فعال می‌شود.">
                    <a href="{{ route('shop.subscriptions') }}" wire:navigate>
                        <x-btn variant="soft" size="sm" icon="crown">مشاهده طرح‌های اشتراک</x-btn>
                    </a>
                </x-empty>
            </div>
        @endif

    {{-- ==================== TAB: لایسنس‌ها ==================== --}}
    @elseif($tab === 'licenses')

        {{-- فیلترها: جستجو + وضعیت --}}
        <div class="card flex flex-col gap-3 p-4 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute start-3.5 top-1/2 size-4 -translate-y-1/2 text-zinc-400" />
                <input type="search" wire:model.live.debounce.400ms="licenseSearch"
                       placeholder="جستجوی نام پکیج یا کلید لایسنس…" class="input ps-10" aria-label="جستجوی لایسنس" />
            </div>
            <select wire:model.live="licenseStatus" class="input lg:w-44" aria-label="فیلتر وضعیت لایسنس">
                <option value="">همه وضعیت‌ها</option>
                <option value="active">فعال</option>
                <option value="expired">منقضی</option>
                <option value="revoked">لغو شده</option>
            </select>
        </div>

        @if($this->licenses->count())
            <div class="card overflow-hidden p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-zinc-200 bg-zinc-50 text-xs text-zinc-500 dark:border-zinc-700/60 dark:bg-zinc-800/60 dark:text-zinc-400">
                                <th class="px-4 py-3 text-start font-bold">پکیج</th>
                                <th class="px-4 py-3 text-start font-bold">کلید لایسنس</th>
                                <th class="px-4 py-3 text-start font-bold">وضعیت</th>
                                <th class="px-4 py-3 text-start font-bold">منبع</th>
                                <th class="px-4 py-3 text-start font-bold">اعتبار</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($this->licenses as $license)
                                <tr wire:key="lic-{{ $license->id }}" class="border-b border-zinc-100 last:border-0 dark:border-zinc-700/40">
                                    <td class="px-4 py-3 font-bold text-zinc-800 dark:text-zinc-100">{{ $license->package?->name }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-zinc-600 dark:text-zinc-300" dir="ltr">{{ $license->license_key }}</td>
                                    <td class="px-4 py-3">
                                        @if($license->status === \App\Models\PackageLicense::STATUS_ACTIVE)
                                            <x-badge variant="success" icon="check-circle">فعال</x-badge>
                                        @elseif($license->status === \App\Models\PackageLicense::STATUS_EXPIRED)
                                            <x-badge variant="warning" icon="clock">منقضی</x-badge>
                                        @else
                                            <x-badge variant="danger" icon="x-circle">لغو شده</x-badge>
                                        @endif
                                    </td>
                                    {{-- Task 96 — منبع صدور لایسنس: خرید مستقیم یا اشتراک --}}
                                    <td class="px-4 py-3">
                                        @if($license->isViaSubscription())
                                            <x-badge variant="warning" icon="crown">اشتراک</x-badge>
                                        @else
                                            <span class="text-xs text-zinc-400">خرید مستقیم</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 tabular-nums text-zinc-500">
                                        {{ $license->expires_at ? verta_date($license->expires_at) : 'نامحدود' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div>{{ $this->licenses->links() }}</div>
        @else
            <div class="card">
                <x-empty icon="shield-check"
                         title="لایسنسی یافت نشد"
                         description="{{ ($licenseSearch !== '' || $licenseStatus !== '') ? 'با این فیلترها لایسنسی یافت نشد؛ فیلترها را تغییر دهید.' : 'پس از خرید پکیج، لایسنس آن در این بخش نمایش داده می‌شود.' }}" />
            </div>
        @endif

    {{-- ==================== TAB: تیکت‌های پشتیبانی ==================== --}}
    @elseif($tab === 'tickets')
        @php($gate = $this->canUseTickets)
        @if(!$gate)
            {{-- گات: بدون اشتراک فعال — پیام واضح به‌جای فرم --}}
            <div class="card mx-auto max-w-xl p-6 text-center">
                <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-amber-100 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">
                    <x-icon name="lock" class="size-7" />
                </span>
                <h3 class="mt-4 text-base font-black text-zinc-900 dark:text-zinc-50">پشتیبانی مخصوص مشتریانِ دارای اشتراک فعال است</h3>
                <p class="mx-auto mt-2 max-w-sm text-sm leading-7 text-zinc-500 dark:text-zinc-400">
                    برای ثبت تیکت و گفتگو با تیم پشتیبانی باید اشتراک فعال داشته باشید.
                    با خرید هر طرح اشتراک، پشتیبانی فوری و ثبت تیکت برای شما باز می‌شود.
                </p>
                <div class="mt-5 flex flex-wrap items-center justify-center gap-2">
                    <a href="{{ route('shop.subscriptions') }}" wire:navigate>
                        <x-btn icon="crown">مشاهده طرح‌های اشتراک</x-btn>
                    </a>
                    @if($this->mySubscription)
                        <a href="{{ route('shop.package', $this->mySubscription->plan?->slug ?? '') }}" wire:navigate>
                            <x-btn variant="secondary" icon="external-link">طرح من</x-btn>
                        </a>
                    @endif
                </div>
            </div>
        @else
            <div class="space-y-4">
                {{-- سربرگ: دکمهٔ تیکت جدید --}}
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="flex items-center gap-2 text-sm text-zinc-500 dark:text-zinc-400">
                        <span class="inline-flex size-2 rounded-full bg-emerald-500"></span>
                        اشتراک شما فعال است — می‌توانید تیکت ثبت کنید.
                    </p>
                    @if(!$showTicketForm)
                        <x-btn icon="plus" wire:click="openTicketForm" :loading="true">تیکت جدید</x-btn>
                    @endif
                </div>

                {{-- فرم تیکت جدید --}}
                @if($showTicketForm)
                    <form wire:submit="createTicket" class="card space-y-4 p-5">
                        <div class="flex items-center gap-2 border-b border-zinc-100 pb-3 dark:border-zinc-800">
                            <x-icon name="message-circle" class="size-5 text-brand-600" />
                            <h3 class="text-sm font-black text-zinc-900 dark:text-zinc-50">ثبت تیکت جدید</h3>
                        </div>

                        <x-field label="موضوع" for="ticket-subject" required>
                            <x-input id="ticket-subject" wire:model="ticketSubject" placeholder="مثلاً: خطا در نصب پکیج روی سایت" class="{{ $errors->has('ticketSubject') ? 'input-error' : '' }}" />
                            @error('ticketSubject') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </x-field>

                        <x-field label="توضیحات" for="ticket-body" required hint="مشکل را کامل توضیح دهید؛ اگر خطا دارید متن خطا را هم بنویسید.">
                            <textarea id="ticket-body" wire:model="ticketBody" rows="5" placeholder="توضیح کامل مشکل…"
                                      class="input {{ $errors->has('ticketBody') ? 'input-error' : '' }}"></textarea>
                            @error('ticketBody') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </x-field>

                        <div class="flex items-center justify-start gap-2 border-t border-zinc-100 pt-4 dark:border-zinc-800">
                            <x-btn type="submit" icon="send" :loading="true">ارسال تیکت</x-btn>
                            <x-btn type="button" variant="secondary" wire:click="hideTicketForm">انصراف</x-btn>
                        </div>
                    </form>
                @endif

                {{-- لیست تیکت‌ها --}}
                @forelse($this->myTickets as $ticket)
                    <div wire:key="ticket-{{ $ticket->id }}" class="card overflow-hidden p-0">
                        {{-- ردیف تیکت --}}
                        <button type="button" wire:click="toggleConversation({{ $ticket->id }})"
                                class="flex w-full cursor-pointer flex-wrap items-center gap-3 p-4 text-start transition-colors hover:bg-zinc-50/80 sm:p-5 dark:hover:bg-zinc-800/40">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-xl {{ $ticket->isClosed() ? 'bg-zinc-100 text-zinc-400 dark:bg-zinc-800' : 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400' }}">
                                <x-icon name="{{ $ticket->isClosed() ? 'check-circle' : 'message-circle' }}" class="size-4.5" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="truncate text-sm font-black text-zinc-900 dark:text-zinc-50">{{ $ticket->subject }}</span>
                                    @if($ticket->isOpen())
                                        <x-badge variant="warning" icon="clock">در انتظار پاسخ</x-badge>
                                    @elseif($ticket->isAnswered())
                                        <x-badge variant="success" icon="corner-up-left">پاسخ داده شد</x-badge>
                                    @else
                                        <x-badge variant="neutral" icon="archive">بسته‌شده</x-badge>
                                    @endif
                                </span>
                                <span class="mt-1 block text-xs text-zinc-400">
                                    {{ verta_date($ticket->created_at) }} · {{ fa_num($ticket->replies->count()) }} پیام
                                    @if($openTicketId === $ticket->id) · برای بستن کلیک کنید @else · برای گفتگو کلیک کنید @endif
                                </span>
                            </span>
                            <x-icon name="chevron-down" class="size-4 shrink-0 text-zinc-400 {{ $openTicketId === $ticket->id ? 'rotate-180 transition-transform' : '' }}" />
                        </button>

                        {{-- گفتگو --}}
                        @if($openTicketId === $ticket->id)
                            <div class="space-y-3 border-t border-zinc-100 bg-zinc-50/60 p-4 sm:p-5 dark:border-zinc-800 dark:bg-zinc-800/30">
                                @foreach($ticket->replies as $reply)
                                    <div wire:key="reply-{{ $reply->id }}"
                                         class="flex flex-col gap-1.5 rounded-2xl p-4 ring-1 {{ $reply->isFromAdmin()
                                             ? 'bg-brand-50/80 ring-brand-100 dark:bg-brand-500/10 dark:ring-brand-400/20'
                                             : 'bg-white ring-zinc-200/70 dark:bg-zinc-900 dark:ring-zinc-700/60' }}">
                                        <p class="flex items-center gap-2 text-xs font-black {{ $reply->isFromAdmin() ? 'text-brand-700 dark:text-brand-400' : 'text-zinc-600 dark:text-zinc-300' }}">
                                            <x-icon name="{{ $reply->isFromAdmin() ? 'badge-check' : 'user' }}" class="size-3.5" />
                                            {{ $reply->authorLabel() }}
                                            <span class="font-medium text-zinc-400">{{ verta_date($reply->created_at) }}</span>
                                        </p>
                                        <p class="whitespace-pre-line text-sm leading-7 text-zinc-700 dark:text-zinc-200">{{ $reply->body }}</p>
                                    </div>
                                @endforeach

                                {{-- فرم پاسخ مشتری (تیکت باز) --}}
                                @if(!$ticket->isClosed())
                                    <form wire:submit="replyToTicket({{ $ticket->id }})" class="flex items-end gap-2 pt-1">
                                        <div class="flex-1">
                                            <textarea wire:model="replyBody" rows="2" placeholder="پاسخ خود را بنویسید…"
                                                      class="input {{ $errors->has('replyBody') ? 'input-error' : '' }}"></textarea>
                                            @error('replyBody') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                        </div>
                                        <x-btn type="submit" icon="send" :loading="true">ارسال</x-btn>
                                    </form>
                                    <div class="flex items-center justify-end">
                                        <x-btn variant="secondary" size="sm" icon="archive" wire:click="closeTicket({{ $ticket->id }})">مشکل حل شد — بستن تیکت</x-btn>
                                    </div>
                                @else
                                    <p class="rounded-xl bg-zinc-100 p-3 text-center text-xs text-zinc-500 dark:bg-zinc-800/60 dark:text-zinc-400">
                                        این تیکت بسته شده است؛ برای موضوع جدید یک تیکت تازه ثبت کنید.
                                    </p>
                                @endif
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="card">
                        <x-empty icon="message-circle"
                                 title="تیکتی یافت نشد"
                                 description="هنوز تیکتی ثبت نکرده‌اید. با «تیکت جدید» سؤال یا مشکل خود را مطرح کنید." />
                    </div>
                @endforelse

                <div>{{ $this->myTickets->links() }}</div>
            </div>
        @endif

    {{-- ==================== TAB: مشخصات ==================== --}}
    {{-- Task 102 — else-if صریح: قبلاً @else بود و با تب‌های جدید (داشبورد/پروژه‌ها/قالب‌ها) هم رندر می‌شد --}}
    @elseif($tab === 'info')
        <div class="card mx-auto w-full max-w-xl p-5 sm:p-6">
            <form wire:submit="saveInfo" class="space-y-4">
                {{-- سربرگ بخش مشخصات با آیکون --}}
                <div class="flex items-center gap-3 border-b border-zinc-100 pb-3 dark:border-zinc-800">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                        <x-icon name="user-pen" class="size-4.5" />
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-sm font-black text-zinc-900 dark:text-zinc-50">مشخصات من</h3>
                        <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">نام، ایمیل و شمارهٔ موبایل خود را به‌روز نگه دارید.</p>
                    </div>
                </div>

                <x-field label="نام و نام خانوادگی" for="pf-name" required>
                    <x-input id="pf-name" wire:model="form.name" placeholder="نام شما" />
                </x-field>

                <x-field label="ایمیل" for="pf-email">
                    <x-input id="pf-email" type="email" wire:model="form.email" placeholder="you@example.com" dir="ltr" class="text-start" />
                </x-field>

                <x-field label="شماره موبایل" for="pf-phone">
                    <x-input id="pf-phone" wire:model="form.phone" placeholder="۰۹۱۲…" dir="ltr" class="text-start" />
                </x-field>

                <div class="flex items-center justify-end border-t border-zinc-100 pt-4 dark:border-zinc-700/50">
                    <x-btn type="submit" icon="save" :loading="true">ذخیره مشخصات</x-btn>
                </div>
            </form>
        </div>
    @endif

        </div>
    </div>
</div>
