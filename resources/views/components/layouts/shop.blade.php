{{--
    Public storefront layout (فروشگاه عمومی).
    Used by Livewire page components:  #[Layout('components.layouts.shop')]
--}}
@props(['title' => null])

@php
    // شخصی‌سازی از پنل «امنیت و امکانات» + نام سایت از تنظیمات عمومی
    $siteName = \App\Support\Features::siteName();
    $announcement = \App\Support\Features::announcementData();
    $footerDescription = \App\Support\Features::footerDescription();
    $footerText = \App\Support\Features::footerText();
    $socialLinks = \App\Support\Features::socialLinks();

    // سئوی مرکزی (Task 82) — عنوان/توضیح/canonical/OG/JSON-LD از Seo::meta()
    // منبع یکتای حقیقت؛ #[Title] استاتیک کامپوننت‌ها از این پس بی‌اثر است.
    $seo = \App\Support\Seo::meta();
@endphp

<!DOCTYPE html>
<html lang="fa" dir="rtl" class="h-full">
<head>
    {{-- ============ Google Analytics (Task 103 — از پنل سئو؛ بلافاصله بعد از <head> طبق راهنمای گوگل) ============
         یا شناسهٔ اندازه‌گیری (G-/GTM-) که تگ آن اینجا ساخته می‌شود،
         یا snippet کامل <script> که کاربر از پنل گوگل کپی کرده — هر دو پشتیبانی می‌شوند.
         هر دو اسکریپت async هستند و رندر صفحه را مسدود نمی‌کنند. --}}
    @php($gaTag = \App\Support\Seo::str('seo_google_analytics'))
    @if($gaTag !== '')
        @if(str_contains($gaTag, '<script'))
            {!! $gaTag !!}
        @elseif(preg_match('/^(G|GTM)-[A-Za-z0-9\-]+$/i', $gaTag))
            @if(str_starts_with(mb_strtoupper($gaTag), 'GTM-'))
                <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ $gaTag }}');</script>
            @else
                <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaTag }}"></script>
                <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{{ $gaTag }}');</script>
            @endif
        @endif
    @endif
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $seo['title'] }}</title>

    <x-seo-head :seo="$seo" :siteSchemas="\App\Support\Seo::siteSchemas()" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script>
        // Apply theme before first paint to avoid a flash.
        window.initDarkMode && window.initDarkMode();
    </script>

    {{--
        Storefront-only styles: گرادیان‌های اختصاصی فروشگاه.
        (تمام utilityهای Tailwind استفاده‌شده در این لایوت/صفحات فروشگاه در باندل CSS موجودند؛
        این بلوک فقط کلاس‌های سفارشی non-Tailwind را تعریف می‌کند.)
    --}}
    <style>
        /* ---------- hero gradients ---------- */
        .shop-hero {
            background-image: linear-gradient(135deg, #0d9488 0%, #0f766e 42%, #18181b 100%);
        }
        .shop-hero-success {
            background-image: linear-gradient(135deg, #059669 0%, #047857 45%, #064e3b 100%);
        }
        .shop-hero-fail {
            background-image: linear-gradient(135deg, #e11d48 0%, #be123c 45%, #4c0519 100%);
        }
        .shop-hero-pending {
            background-image: linear-gradient(135deg, #f59e0b 0%, #d97706 45%, #78350f 100%);
        }
        .shop-hero-glow {
            background: radial-gradient(closest-side, rgba(45, 212, 191, 0.35), transparent);
        }
        .shop-hero-title {
            background-image: linear-gradient(to bottom, #ffffff 30%, rgba(153, 246, 228, 0.85));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        /* ---------- gradient placeholder for package cards ---------- */
        .shop-thumb {
            background-image: linear-gradient(135deg, #0d9488 0%, #10b981 55%, #047857 100%);
        }
    </style>
</head>

<body class="min-h-screen bg-zinc-50 antialiased dark:bg-zinc-950">

    {{-- ============ Header (sticky) ============ --}}
    <header class="sticky top-0 z-40 border-b border-zinc-200/70 bg-white/80 backdrop-blur-md dark:border-zinc-800 dark:bg-zinc-950/80">
        <div class="mx-auto flex h-16 w-full max-w-7xl items-center gap-3 px-4 sm:px-6">
            {{-- brand --}}
            <a href="{{ route('shop.home') }}" wire:navigate class="flex items-center gap-2.5">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-brand-400 to-brand-600 text-white shadow-lg shadow-pop">
                    <x-icon name="rocket" class="size-5" />
                </span>
                <span class="hidden text-sm font-black text-zinc-900 sm:block dark:text-zinc-50">{{ $siteName }}</span>
            </a>

            <span class="hidden h-6 w-px bg-zinc-200 sm:block dark:bg-zinc-800" aria-hidden="true"></span>

            {{-- nav — آیتم‌ها از پنل «صفحهٔ اصلی فروشگاه» ← تب «منوی هدر» (ترتیب + روشن/خاموش) — Task 61.
                 FIX (سرریز افقی موبایل): برچسب متنی لینک‌ها زیر sm مخفی می‌شود (فقط آیکون) +
                 خود nav در عرض‌های خیلی کوچک اسکرول افقی می‌گیرد تا هرگز صفحه را عریض نکند --}}
            <nav class="flex max-w-full items-center gap-1 overflow-x-auto [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" aria-label="ناوبری فروشگاه">
                @foreach(\App\Support\ShopMenu::orderedItems() as $item)
                    @php($menuActive = collect($item['routes'])->contains(fn ($pattern) => request()->routeIs($pattern)))
                    <a href="{{ route($item['routes'][0]) }}" wire:navigate wire:key="shop-menu-{{ $item['key'] }}"
                       @class([
                           'flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition-colors',
                           'bg-brand-500/10 text-brand-600 dark:text-brand-400' => $menuActive,
                           'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100' => ! $menuActive,
                       ])
                       @if($menuActive) aria-current="page" @endif>
                        <x-icon name="{{ $item['icon'] }}" class="size-4.5" />
                        <span class="hidden sm:block">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="flex-1"></div>

            {{-- FIX (دکمه تم صفحه اصلی کار نمی‌کرد): @click فقط داخل یک کامپوننت Alpine
                 (x-data) پردازش می‌شود؛ body فروشگاه x-data ندارد → دکمه مرده بود.
                 x-data روی هدر این مشکل را رفع می‌کند. --}}
            {{-- dark mode --}}
            <button type="button" x-data @click="window.toggleDarkMode()"
                    class="rounded-xl p-2 text-zinc-400 transition-colors hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-amber-300"
                    aria-label="تغییر پوسته روشن/تاریک">
                <x-icon name="moon" class="hidden size-5 dark:block" />
                <x-icon name="sun" class="size-5 dark:hidden" />
            </button>

            @php($shopCustomer = auth('customer')->user())
            @if($shopCustomer)
                {{-- مشتری واردشده: پروفایل + خروج --}}
                <a href="{{ route('customer.profile') }}" wire:navigate
                   class="flex items-center gap-2 rounded-xl bg-zinc-100/80 py-1.5 pe-3 ps-1.5 text-xs font-bold text-zinc-700 transition-colors hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700"
                   title="پروفایل من">
                    <x-avatar :name="$shopCustomer->name ?? 'مشتری'" size="sm" />
                    <span class="hidden max-w-24 truncate sm:block">{{ $shopCustomer->name ?: 'مشتری' }}</span>
                </a>
                <form method="POST" action="{{ route('shop.logout') }}" id="customer-logout-form" class="contents">
                    @csrf
                </form>
                <button type="button"
                        onclick="document.getElementById('customer-logout-form').submit()"
                        class="rounded-xl p-2 text-zinc-400 transition-colors hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-400"
                        title="خروج از حساب مشتری" aria-label="خروج">
                    <x-icon name="log-out" class="size-4.5" />
                </button>
            @else
                {{-- ورود مشتری --}}
                <a href="{{ route('shop.login', ['redirect' => url()->current()]) }}" wire:navigate rel="nofollow"
                   class="flex items-center gap-1.5 rounded-xl bg-brand-50 px-3 py-2 text-xs font-bold text-brand-700 transition-colors hover:bg-brand-100 dark:bg-brand-500/10 dark:text-brand-300 dark:hover:bg-brand-500/20">
                    <x-icon name="log-in" class="size-4" />
                    <span class="hidden sm:block">ورود مشتریان</span>
                </a>
            @endif

            {{-- Task 61: لینک «ورود مدیر» از هدر فروشگاه حذف شد (کاهش سطح نمایش پنل مدیریت) —
                 صفحهٔ ورود مدیران همچنان از مسیر مستقیم /login در دسترس است. --}}
        </div>
    </header>

    {{-- ============ Announcement bar (نوار اعلان — از پنل امنیت و امکانات) ============ --}}
    @if($announcement['enabled'] && $announcement['text'] !== '')
        <div x-data="{ annClosed: localStorage.getItem('shop-ann-closed') === '{{ $announcement['hash'] }}' }"
             x-show="!annClosed" x-cloak style="display: none" role="region" aria-label="اعلان سایت">
            <div class="relative px-4 py-2.5 text-center text-sm font-bold sm:px-6"
                 style="background-color: {{ $announcement['bg'] }}; color: {{ $announcement['color'] }};">
                <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-x-2 gap-y-1">
                    <x-icon name="megaphone" class="size-4 shrink-0 opacity-80" />
                    <span>{{ $announcement['text'] }}</span>
                    @if($announcement['link'] !== '')
                        <a href="{{ $announcement['link'] }}" class="inline-flex items-center gap-1 underline underline-offset-4 transition-opacity hover:opacity-80">
                            {{ $announcement['link_text'] !== '' ? $announcement['link_text'] : 'اطلاعات بیشتر' }}
                            <x-icon name="arrow-left" class="size-3.5" />
                        </a>
                    @endif
                </div>
                @if($announcement['dismissible'])
                    <button type="button"
                            class="absolute inset-y-0 start-2 my-auto flex size-7 items-center justify-center rounded-lg opacity-70 transition-opacity hover:opacity-100"
                            style="color: {{ $announcement['color'] }};"
                            @click="localStorage.setItem('shop-ann-closed', '{{ $announcement['hash'] }}'); annClosed = true"
                            aria-label="بستن اعلان">
                        <x-icon name="x" class="size-4" />
                    </button>
                @endif
            </div>
        </div>
    @endif

    {{-- ============ Content ============ --}}
    <main class="pb-8 sm:pb-10">
        {{ $slot }}
    </main>

    {{-- ============ Footer ============ --}}
    {{-- فوتر چسبیده به محتوای بالای خود (جریان عادی سند) — نه چسبیده به پایین ویوپورت --}}
    <footer class="border-t border-zinc-200/70 bg-white dark:border-zinc-800 dark:bg-zinc-900">

        {{-- مجوزها و نشان‌های اعتماد — تصویر یا کد HTML از پنل «صفحهٔ اصلی فروشگاه» (Task 82؛ سازگار با کد اینماد قدیمی) --}}
        @php($footerBadges = \App\Support\HomePage::badges())
        @if(count($footerBadges) > 0)
            <div class="mx-auto w-full max-w-7xl border-b border-zinc-200/70 px-4 py-4 sm:px-6 dark:border-zinc-800" aria-label="نشان‌های اعتماد و مجوزها">
                <div class="flex flex-wrap items-center justify-center gap-5 text-center">
                    @foreach($footerBadges as $badge)
                        @if($badge['type'] === 'image')
                            @php($badgeHref = $badge['link'] !== '' ? $badge['link'] : null)
                            @if($badgeHref)
                                <a href="{{ $badgeHref }}" @if(! str_starts_with($badgeHref, url('/'))) target="_blank" rel="noopener noreferrer nofollow" @endif
                                   title="{{ $badge['title'] }}" aria-label="{{ $badge['title'] ?: 'مجوز' }}">
                                    <img src="{{ \App\Support\HomePage::badgeImageUrl($badge['image']) }}"
                                         alt="{{ $badge['title'] ?: 'مجوز' }}"
                                         loading="lazy" decoding="async"
                                         class="h-24 w-auto max-w-[180px] rounded-lg object-contain">
                                </a>
                            @else
                                <img src="{{ \App\Support\HomePage::badgeImageUrl($badge['image']) }}"
                                     alt="{{ $badge['title'] ?: 'مجوز' }}"
                                     loading="lazy" decoding="async" title="{{ $badge['title'] }}"
                                     class="h-24 w-auto max-w-[180px] rounded-lg object-contain">
                            @endif
                        @else
                            {!! $badge['code'] !!}
                        @endif
                    @endforeach
                </div>
            </div>
        @endif

        <div class="mx-auto flex w-full max-w-7xl flex-col items-center justify-between gap-3 px-4 py-6 text-center sm:flex-row sm:text-start sm:px-6">
            <div class="flex items-center gap-2.5">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-brand-400 to-brand-600 text-white">
                    <x-icon name="rocket" class="size-4" />
                </span>
                <div>
                    <p class="text-xs font-black text-zinc-800 dark:text-zinc-100">{{ $siteName }}</p>
                    <p class="mt-0.5 text-xs leading-none text-zinc-400">{{ $footerDescription !== '' ? $footerDescription : 'مرکز توزیع پکیج و آپدیت پروژه‌ها' }}</p>
                </div>
            </div>
            <div class="flex flex-col items-center gap-3 sm:items-end">
                @if(count($socialLinks) > 0)
                    <div class="flex items-center gap-1">
                        @foreach($socialLinks as $social)
                            <a href="{{ $social['url'] }}" @if(!str_starts_with($social['url'], 'mailto:')) target="_blank" rel="noopener noreferrer" @endif
                               class="rounded-xl p-2 text-zinc-400 transition-colors hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200"
                               title="{{ $social['title'] }}" aria-label="{{ $social['title'] }}">
                                <x-icon name="{{ $social['icon'] }}" class="size-4.5" />
                                {{-- Task 102 — لینک بدون متن: متن پنهان برای اسکرین‌ریدر و خزنده --}}
                                <span class="sr-only">{{ $social['title'] ?: 'شبکهٔ اجتماعی' }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
                <p class="text-xs text-zinc-400">
                    @if($footerText !== '')
                        {{ $footerText }}
                    @else
                        © {{ fa_num(verta_date(now(), 'Y')) }} {{ $siteName }} · تمامی حقوق محفوظ است.
                    @endif
                </p>
            </div>
        </div>
    </footer>

    {{-- ============ Toasts (same system as admin; icon/color per type) ============ --}}
    <div x-data x-cloak class="fixed bottom-4 start-4 z-[70] flex w-full max-w-sm flex-col gap-2" aria-live="polite">
        <template x-for="toast in $store.toasts.items" :key="toast.id">
            <div x-transition:enter.duration.200ms x-transition:leave.duration.150ms
                 class="pointer-events-auto flex items-center gap-3 rounded-2xl bg-white p-3.5 pe-2 shadow-pop ring-1 dark:bg-zinc-800"
                 :class="toast.type === 'error'
                    ? 'ring-rose-500/20 dark:ring-rose-400/20'
                    : (toast.type === 'warning'
                        ? 'ring-amber-500/20 dark:ring-amber-400/20'
                        : 'ring-emerald-500/20 dark:ring-emerald-400/20')">
                <div class="flex size-9 shrink-0 items-center justify-center rounded-xl"
                     :class="toast.type === 'error'
                        ? 'bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400'
                        : (toast.type === 'warning'
                            ? 'bg-amber-100 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400'
                            : 'bg-emerald-100 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400')">
                    <x-icon name="x-circle" class="size-5" x-show="toast.type === 'error'" />
                    <x-icon name="alert-triangle" class="size-5" x-show="toast.type === 'warning'" />
                    <x-icon name="check-circle" class="size-5" x-show="toast.type !== 'error' && toast.type !== 'warning'" />
                </div>
                <p class="flex-1 text-sm font-medium text-zinc-700 dark:text-zinc-200" x-text="toast.message"></p>
                <button type="button" @click="$store.toasts.dismiss(toast.id)" class="rounded-lg p-1.5 text-zinc-400 transition-colors hover:bg-zinc-100 hover:text-zinc-600 dark:hover:bg-zinc-700" aria-label="بستن">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
        </template>
    </div>

    {{-- Flash session -> toast bridge --}}
    @if(session('success') || session('error') || session('warning'))
        <div x-data x-init="$store.toasts.push(@js(session('success') ?? session('error') ?? session('warning')), @js(session('error') ? 'error' : (session('warning') ? 'warning' : 'success')))" class="hidden"></div>
    @endif

    {{-- ============ به‌روزرسانی متاها در ناوبری SPA (wire:navigate — Task 82) ============
         خزنده‌ها HTML سرورساید هر URL را با متاهای درست می‌گیرند (سئوی SPA سالم است)؛
         این اسکریپت فقط برای تجربهٔ کاربری است: هنگام ناوبری Livewire، description/canonical/
         og/twitter از JSON همین صفحه در head مرورگر به‌روز می‌شوند (title را خود Livewire عوض می‌کند). --}}
    <script type="application/json" id="seo-page-meta">{!! json_encode(array_filter($seo, fn ($v, $k) => in_array($k, ['description', 'canonical', 'image', 'ogType', 'title'], true), ARRAY_FILTER_USE_BOTH), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
    <script>
        (function () {
            function applySeoMeta() {
                var el = document.getElementById('seo-page-meta');
                if (!el) return;
                var data;
                try { data = JSON.parse(el.textContent); } catch (e) { return; }
                if (!data) return;
                function meta(selector) { return document.head.querySelector(selector); }
                function ensureMeta(name, attrName) {
                    var m = meta('[' + attrName + '="' + name + '"]');
                    if (!m) { m = document.createElement('meta'); m.setAttribute(attrName, name); document.head.appendChild(m); }
                    return m;
                }
                if (data.description) ensureMeta('description', 'name').setAttribute('content', data.description);
                if (data.canonical) {
                    var link = meta('link[rel="canonical"]');
                    if (!link) { link = document.createElement('link'); link.rel = 'canonical'; document.head.appendChild(link); }
                    link.href = data.canonical;
                }
                if (data.title) ensureMeta('og:title', 'property').setAttribute('content', data.title);
                if (data.description) ensureMeta('og:description', 'property').setAttribute('content', data.description);
                if (data.canonical) ensureMeta('og:url', 'property').setAttribute('content', data.canonical);
                if (data.ogType) ensureMeta('og:type', 'property').setAttribute('content', data.ogType);
                if (data.image) ensureMeta('og:image', 'property').setAttribute('content', data.image);
                if (data.title) ensureMeta('twitter:title', 'name').setAttribute('content', data.title);
                if (data.description) ensureMeta('twitter:description', 'name').setAttribute('content', data.description);
                if (data.image) ensureMeta('twitter:image', 'name').setAttribute('content', data.image);
            }
            document.addEventListener('livewire:navigated', applySeoMeta);
        })();
    </script>

</body>
</html>
