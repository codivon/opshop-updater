{{-- Task 102 — تک‌صفحهٔ پروژه هم‌طراز تک‌صفحهٔ قالب: ظرف مرکزی + تصویر sticky + آمار و مشخصات زیر تصویر --}}
<div class="mx-auto w-full max-w-7xl space-y-8 px-4 pt-6 sm:px-6">
{{-- Task 102 — تعریف lg:sticky طبق درخواست کاربر (همان تک‌صفحهٔ قالب): sticky با فاصلهٔ ۸۰px از بالا --}}
<style>
    @media (min-width: 64rem) {
        .lg\:sticky {
            position: sticky;
            top: 80px;
        }
    }
</style>
@php
    // Task 102 — آمار و مشخصات پروژه (ستون رسانه) — همان الگوی تک‌صفحهٔ قالب
    $approvedCommentsCount = $product->approvedCommentsCount();

    $specs = [];
    if ($product->category) {
        $specs[] = ['icon' => 'tag', 'label' => 'دسته‌بندی', 'value' => $product->category->name, 'url' => route('shop.products').'?category='.$product->category_id];
    }
    if ($product->latestVersion) {
        $specs[] = ['icon' => 'layers', 'label' => 'نسخهٔ فعلی', 'value' => 'v'.$product->latestVersion->version];
        $lastUpdate = $product->latestVersion->release_date ?? $product->latestVersion->created_at;
        if ($lastUpdate) {
            $specs[] = ['icon' => 'calendar-clock', 'label' => 'آخرین بروزرسانی', 'value' => verta_date($lastUpdate)];
        }
        if ($product->latestVersion->file_size_human) {
            $specs[] = ['icon' => 'database', 'label' => 'حجم آخرین نسخه', 'value' => $product->latestVersion->file_size_human];
        }
    }
    $specs[] = ['icon' => 'shield-check', 'label' => 'نوع عرضه', 'value' => 'فایل کامل پروژه'];
@endphp

    {{-- ============ Breadcrumb ============ --}}
    <nav aria-label="مسیر" class="flex items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
        <a href="{{ route('shop.home') }}" wire:navigate class="transition-colors hover:text-brand-600 dark:hover:text-brand-400">فروشگاه</a>
        <x-icon name="chevron-left" class="size-3" />
        <span class="text-zinc-400">پروژه‌ها</span>
        <x-icon name="chevron-left" class="size-3" />
        <span class="truncate font-bold text-zinc-700 dark:text-zinc-200">{{ $product->name }}</span>
    </nav>

    {{-- ============ Hero (هم‌طراز تک‌صفحهٔ قالب — Task 102) ============ --}}
    <section class="grid grid-cols-1 gap-6 lg:grid-cols-5">

        {{-- ستون رسانه: تصویر + آمار + مشخصات — در دسکتاپ sticky (top:80px با استایل بالای صفحه) --}}
        <div class="flex flex-col lg:col-span-3 lg:sticky" style="height: max-content;">
            <div class="z-20">
                <div class="card group relative aspect-video overflow-hidden p-0">
                    <img src="{{ $product->thumbnail_url }}" alt="{{ $product->name }}"
                         width="1280" height="720" decoding="async"
                         class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.02]"
                         onerror="this.style.display='none';this.parentElement.classList.add('shop-thumb')">
                    @if(!$product->thumbnail)
                        <div class="absolute inset-0 flex items-center justify-center">
                            <x-icon name="rocket" class="size-16 text-white/80" />
                        </div>
                    @endif

                    @if($product->latestVersion)
                        <span class="absolute bottom-3 start-3 z-20 inline-flex items-center gap-1 rounded-lg bg-zinc-950/70 px-2.5 py-1 font-mono text-xs font-bold text-white backdrop-blur" dir="ltr">
                            v{{ $product->latestVersion->version }}
                        </span>
                    @endif

                    {{-- Task 103 — لایهٔ شیشه‌ای پیش‌نمایش آنلاین روی تصویر --}}
                    @if($product->demo_url)
                        <a href="{{ $product->demo_url }}" target="_blank" rel="noopener nofollow"
                           class="absolute inset-0 z-10 flex items-center justify-center"
                           aria-label="مشاهده پیش‌نمایش آنلاین {{ $product->name }}">
                            <span class="inline-flex items-center gap-2 rounded-2xl bg-zinc-950/45 px-5 py-2.5 text-sm font-black text-white ring-1 ring-white/25 backdrop-blur-md transition-all duration-300 group-hover:scale-105 group-hover:bg-zinc-950/60 group-hover:ring-white/40">
                                <x-icon name="external-link" class="size-4" />
                                پیش‌نمایش آنلاین
                            </span>
                        </a>
                    @endif
                </div>
            </div>

            {{-- آمار پروژه --}}
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                {{-- امتیاز --}}
                <div class="flex items-center gap-2.5 rounded-2xl bg-white p-3 ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-700/60">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-500 dark:bg-amber-500/10 dark:text-amber-400">
                        <x-icon name="star" class="size-4.5" />
                    </span>
                    <div class="min-w-0 leading-tight">
                        <p class="truncate text-sm font-black tabular-nums text-zinc-900 dark:text-zinc-50">{{ $product->rating ? fa_num($product->rating) : '—' }}</p>
                        <p class="mt-0.5 truncate text-[11px] text-zinc-400">{{ fa_num($approvedCommentsCount) }} دیدگاه</p>
                    </div>
                </div>
                {{-- فروش --}}
                <div class="flex items-center gap-2.5 rounded-2xl bg-white p-3 ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-700/60">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <x-icon name="receipt" class="size-4.5" />
                    </span>
                    <div class="min-w-0 leading-tight">
                        <p class="truncate text-sm font-black tabular-nums text-zinc-900 dark:text-zinc-50">{{ fa_num($product->sales_count) }}</p>
                        <p class="mt-0.5 truncate text-[11px] text-zinc-400">فروش</p>
                    </div>
                </div>
                {{-- بازدید --}}
                <div class="flex items-center gap-2.5 rounded-2xl bg-white p-3 ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-700/60">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400">
                        <x-icon name="eye" class="size-4.5" />
                    </span>
                    <div class="min-w-0 leading-tight">
                        <p class="truncate text-sm font-black tabular-nums text-zinc-900 dark:text-zinc-50">{{ fa_num($product->views_count) }}</p>
                        <p class="mt-0.5 truncate text-[11px] text-zinc-400">بازدید</p>
                    </div>
                </div>
                {{-- نسخه‌ها --}}
                <div class="flex items-center gap-2.5 rounded-2xl bg-white p-3 ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:ring-zinc-700/60">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                        <x-icon name="layers" class="size-4.5" />
                    </span>
                    <div class="min-w-0 leading-tight">
                        <p class="truncate text-sm font-black tabular-nums text-zinc-900 dark:text-zinc-50">{{ fa_num($product->versions()->count()) }}</p>
                        <p class="mt-0.5 truncate text-[11px] text-zinc-400">نسخه</p>
                    </div>
                </div>
            </div>

            {{-- مشخصات پروژه --}}
            <div class="card mt-3 flex-1 p-0">
                <ul class="flex h-full flex-col justify-evenly divide-y divide-zinc-100 text-sm dark:divide-zinc-800">
                    @foreach($specs as $spec)
                        <li class="flex items-center justify-between gap-3 px-4 py-2.5">
                            <span class="flex shrink-0 items-center gap-2 text-zinc-500 dark:text-zinc-400">
                                <x-icon name="{{ $spec['icon'] }}" class="size-4" />
                                {{ $spec['label'] }}
                            </span>
                            @if(! empty($spec['url']))
                                <a href="{{ $spec['url'] }}" wire:navigate
                                   class="truncate font-bold text-brand-600 transition-colors hover:text-brand-700 dark:text-brand-400">
                                    {{ $spec['value'] }}
                                </a>
                            @else
                                <span class="truncate font-bold text-zinc-800 dark:text-zinc-100">{{ $spec['value'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- info + buy box --}}
        <div class="space-y-4 lg:col-span-2">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    @if($product->category)
                        <a href="{{ route('shop.products') }}?category={{ $product->category_id }}" wire:navigate
                           class="transition-transform hover:scale-105">
                            <x-badge variant="primary" icon="tag">{{ $product->category->name }}</x-badge>
                        </a>
                    @endif
                    @if($product->is_free || $product->final_price <= 0)
                        <x-badge variant="success" icon="gift">رایگان</x-badge>
                    @elseif($product->discount > 0)
                        <x-badge variant="danger" icon="tag">{{ fa_num($product->discount) }}٪ تخفیف</x-badge>
                    @endif
                </div>

                <h1 class="mt-3 text-2xl font-black leading-relaxed text-zinc-900 dark:text-zinc-50">
                    {{ $product->name }}
                </h1>
            </div>

            {{-- Task 103 — دکمهٔ گرادیانی پیش‌نمایش آنلاین (فقط وقتی آدرس دمو ثبت شده) --}}
            @if($product->demo_url)
                <a href="{{ $product->demo_url }}" target="_blank" rel="noopener nofollow"
                   class="group flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-brand-600 to-violet-600 px-4 py-3.5 text-sm font-black text-white shadow-lg shadow-brand-500/25 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-violet-500/30"
                   aria-label="مشاهده پیش‌نمایش آنلاین {{ $product->name }}">
                    <x-icon name="eye" class="size-4" />
                    مشاهده پیش‌نمایش آنلاین پروژه (دمو)
                    <x-icon name="external-link" class="size-4 opacity-80 transition-transform duration-300 group-hover:-translate-y-0.5 group-hover:translate-x-0.5" />
                </a>
            @endif

            @if($product->short_description)
                <p class="whitespace-pre-line rounded-2xl bg-white p-4 text-sm leading-7 text-zinc-600 ring-1 ring-zinc-200/80 dark:bg-zinc-900 dark:text-zinc-300 dark:ring-zinc-700/60">
                    {{ $product->short_description }}
                </p>
            @endif

            {{-- ============ Buy box ============ --}}
            <div class="card space-y-4 p-5 sm:p-6">
                <div class="flex items-end justify-between">
                    <div>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">قیمت پروژه</p>
                        <div class="mt-1 flex flex-wrap items-baseline gap-2">
                            @if($product->is_effectively_free)
                                <span class="text-2xl font-black text-emerald-600 dark:text-emerald-400">رایگان</span>
                            @elseif($this->appliedDiscount)
                                @php($applied = $this->appliedDiscount)
                                @if($product->discount > 0)
                                    <span class="text-sm text-zinc-400 line-through">{{ money($product->price) }}</span>
                                @endif
                                <span class="text-sm text-zinc-400 line-through">{{ money($product->final_price) }}</span>
                                @if($applied['final'] <= 0)
                                    <span class="text-2xl font-black text-emerald-600 dark:text-emerald-400">رایگان با کد تخفیف</span>
                                @else
                                    <span class="text-2xl font-black tabular-nums text-emerald-600 dark:text-emerald-400">{{ money($applied['final']) }}</span>
                                @endif
                            @else
                                @if($product->discount > 0)
                                    <span class="text-sm text-zinc-400 line-through">{{ money($product->price) }}</span>
                                @endif
                                <span class="text-2xl font-black tabular-nums text-zinc-900 dark:text-zinc-50">{{ money($product->final_price) }}</span>
                            @endif
                        </div>
                    </div>
                    {{-- Task 102 — خرید پروژه فقط با حساب مشتری --}}
                    <span class="inline-flex items-center gap-1 rounded-xl bg-zinc-100 px-2.5 py-1 text-[11px] font-bold text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                        <x-icon name="user-check" class="size-3.5" />
                        خرید با حساب مشتری
                    </span>
                </div>

                {{-- Task 102 — هشدار ورود برای مهمان‌ها --}}
                @unless(auth('customer')->check())
                    <div class="flex items-start gap-2.5 rounded-2xl bg-brand-50 p-4 text-xs leading-6 text-brand-800 ring-1 ring-brand-200 dark:bg-brand-500/10 dark:text-brand-300 dark:ring-brand-400/20">
                        <x-icon name="log-in" class="mt-0.5 size-4 shrink-0" />
                        <span>
                            برای خرید و دانلود پروژه، ابتدا باید
                            <a href="{{ route('shop.login', ['redirect' => url()->current()]) }}" wire:navigate rel="nofollow" class="font-black underline underline-offset-4">وارد حساب مشتری شوید</a>
                            یا ثبت‌نام کنید؛ پس از خرید، پروژه در پنل مشتری (بخش «پروژه‌های من») همیشه در دسترس می‌ماند.
                        </span>
                    </div>
                @endunless

                @php($appliedDiscount = $this->appliedDiscount)
                @php($productFree = $product->is_effectively_free || ($appliedDiscount !== null && $appliedDiscount['final'] <= 0))

                {{-- کد تخفیف --}}
                @include('livewire.shop.partials.discount-field', ['baseAmount' => (int) $product->final_price])

                @unless($productFree)
                    @include('livewire.shop.partials.gateway-picker', ['gateways' => $this->gateways])

                    {{-- کپچای فرم پرداخت (ضدربات — درایور از پنل امنیت و امکانات) --}}
                    @if(\App\Support\Features::captcha('checkout'))
                        <x-captcha spot="checkout" wireTarget="captcha" name="captcha" refreshWire="refreshCaptcha" />
                    @endif
                @endunless

                <x-btn wire:click="buy" :loading="true" size="lg" class="w-full"
                       :icon="$productFree ? 'download' : 'credit-card'">
                    @if($productFree)
                        {{ $appliedDiscount !== null ? 'دریافت رایگان با کد تخفیف' : 'دریافت رایگان و دانلود' }}
                    @else
                        خرید و دانلود فوری
                    @endif
                </x-btn>

                <p class="text-center text-[11px] leading-5 text-zinc-400">
                    @if(auth('customer')->check())
                        پس از پرداخت، مستقیماً به صفحه دانلود هدایت می‌شوید و پروژه در «پروژه‌های من» ثبت می‌شود.
                    @else
                        با زدن دکمهٔ خرید به صفحهٔ ورود/ثبت‌نام مشتری هدایت می‌شوید.
                    @endif
                </p>
            </div>
        </div>
    </section>

    {{-- ============ Tabs: توضیحات / دیدگاه‌ها ============ --}}
    {{-- توضیحات و دیدگاه‌ها هرکدام در تب جدا + شمارنده دیدگاه‌های تأییدشده روی تب --}}
    @php($approvedCommentsCount = $product->approvedCommentsCount())
    <section class="card overflow-hidden" id="description" x-data="{ shopTab: 'description' }">
        <div class="flex items-center gap-1 overflow-x-auto border-b border-zinc-100 px-2 dark:border-zinc-800 sm:px-4" role="tablist" aria-label="توضیحات و دیدگاه‌ها">
            <button type="button" @click="shopTab = 'description'" role="tab"
                    :aria-selected="(shopTab === 'description').toString()"
                    class="-mb-px cursor-pointer whitespace-nowrap border-b-2 px-4 py-3.5 text-sm font-black transition-colors"
                    :class="shopTab === 'description'
                        ? 'border-brand-500 text-brand-600 dark:border-brand-400 dark:text-brand-400'
                        : 'border-transparent text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200'">
                <span class="inline-flex items-center gap-1.5">
                    <x-icon name="file-text" class="size-4" />
                    توضیحات پروژه
                </span>
            </button>
            <button type="button" @click="shopTab = 'comments'" role="tab"
                    :aria-selected="(shopTab === 'comments').toString()"
                    class="-mb-px cursor-pointer whitespace-nowrap border-b-2 px-4 py-3.5 text-sm font-black transition-colors"
                    :class="shopTab === 'comments'
                        ? 'border-brand-500 text-brand-600 dark:border-brand-400 dark:text-brand-400'
                        : 'border-transparent text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200'">
                <span class="inline-flex items-center gap-1.5">
                    <x-icon name="message-square" class="size-4" />
                    دیدگاه‌ها
                    <span class="rounded-full px-2 py-0.5 text-[11px] tabular-nums transition-colors"
                          :class="shopTab === 'comments'
                              ? 'bg-brand-100 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400'
                              : 'bg-zinc-100 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400'">{{ fa_num($approvedCommentsCount) }}</span>
                </span>
            </button>
        </div>

        {{-- panel: توضیحات --}}
        <div x-show="shopTab === 'description'" role="tabpanel" class="p-5 sm:p-6">
            @if($product->description)
                <div class="rich-content text-sm leading-8 text-zinc-700 dark:text-zinc-300">
                    {!! $product->description !!}
                </div>
            @else
                <x-empty icon="file-text" title="توضیحاتی ثبت نشده" />
            @endif
        </div>

        {{-- panel: دیدگاه‌ها --}}
        <div x-show="shopTab === 'comments'" x-cloak role="tabpanel" class="p-5 sm:p-6">
            <livewire:shop.comment-section :model="$product" label="محصول" :key="'cs-product-'.$product->id" />
        </div>
    </section>

    {{-- ============ Versions ============ --}}
    @if($this->versions->count())
        <section class="card p-5 sm:p-6" id="versions">
            <h2 class="flex items-center gap-2 text-lg font-black text-zinc-900 dark:text-zinc-50">
                <x-icon name="layers" class="size-5 text-brand-600" />
                نسخه‌ها و تغییرات
            </h2>

            <div class="mt-5 space-y-4">
                @foreach($this->versions as $version)
                    <div class="rounded-2xl bg-zinc-50 p-4 ring-1 ring-zinc-200/70 dark:bg-zinc-800/50 dark:ring-zinc-700/50" wire:key="shpver-{{ $version->id }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-lg bg-zinc-950 px-2.5 py-1 font-mono text-xs font-bold text-white dark:bg-zinc-700" dir="ltr">v{{ $version->version }}</span>
                                <x-badge variant="neutral">{{ $version::TYPE_LABELS[$version->type] ?? $version->type }}</x-badge>
                                @if($version->is_mandatory)
                                    <x-badge variant="danger" icon="alert-triangle">اجباری</x-badge>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-zinc-500 dark:text-zinc-400">
                                @if($version->release_date)
                                    <span class="inline-flex items-center gap-1"><x-icon name="calendar-clock" class="size-3.5" /> {{ verta_date($version->release_date) }}</span>
                                @endif
                                <span class="inline-flex items-center gap-1"><x-icon name="database" class="size-3.5" /> {{ $version->file_size_human }}</span>
                            </div>
                        </div>

                        @if($version->changelog)
                            <div class="mt-3 whitespace-pre-line text-sm leading-7 text-zinc-600 dark:text-zinc-300">{{ $version->changelog }}</div>
                        @endif

                        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                            @if($version->what_added)
                                <div class="rounded-xl bg-emerald-50/70 p-3 text-xs leading-6 text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300">
                                    <p class="mb-1 font-black">✚ اضافه شد</p>
                                    <p class="whitespace-pre-line">{{ $version->what_added }}</p>
                                </div>
                            @endif
                            @if($version->what_changed)
                                <div class="rounded-xl bg-amber-50/70 p-3 text-xs leading-6 text-amber-800 dark:bg-amber-500/10 dark:text-amber-300">
                                    <p class="mb-1 font-black">⟳ تغییر کرد</p>
                                    <p class="whitespace-pre-line">{{ $version->what_changed }}</p>
                                </div>
                            @endif
                            @if($version->what_fixed)
                                <div class="rounded-xl bg-brand-50/70 p-3 text-xs leading-6 text-brand-800 dark:bg-brand-500/10 dark:text-brand-300">
                                    <p class="mb-1 font-black">✓ رفع شد</p>
                                    <p class="whitespace-pre-line">{{ $version->what_fixed }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- مودال هشدار فیلترشکن/VPN — گارد IP پرداخت --}}
    <x-vpn-guard-modal wireModel="showVpnModal" retryMethod="buy" />
</div>
