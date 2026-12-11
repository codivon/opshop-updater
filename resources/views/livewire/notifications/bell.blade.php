{{-- Task 105 — زنگ نوتیفیکیشن پنل مدیریت + نوتیفیکیشن سیستمی (OS/Web Push) --}}
<div x-data="{ open: false }" class="relative" wire:poll.15s="pollNow">

    {{-- trigger --}}
    <button type="button" @click="open = ! open"
            class="relative rounded-xl p-2 text-zinc-400 transition-colors hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200"
            aria-label="نوتیفیکیشن‌ها" title="نوتیفیکیشن‌ها">
        <x-icon name="bell" class="size-5" />
        @if($unreadCount > 0)
            <span class="absolute -top-0.5 end-0.5 flex size-4.5 items-center justify-center rounded-full bg-rose-500 text-[10px] font-black text-white ring-2 ring-white dark:ring-zinc-950">
                {{ $unreadCount > 9 ? '۹+' : fa_num($unreadCount) }}
            </span>
        @endif
    </button>

    {{-- dropdown --}}
    <div x-show="open" x-cloak @click.outside="open = false" x-transition.opacity.duration.150ms
         class="absolute end-0 top-full z-50 mt-2 w-80 sm:w-96 overflow-hidden rounded-2xl bg-white shadow-pop ring-1 ring-zinc-200/70 dark:bg-zinc-900 dark:ring-zinc-700"
         role="dialog" aria-label="لیست نوتیفیکیشن‌ها">

        <div class="flex items-center justify-between border-b border-zinc-100 px-4 py-3 dark:border-zinc-800">
            <p class="text-sm font-black text-zinc-800 dark:text-zinc-100">نوتیفیکیشن‌ها</p>
            @if($unreadCount > 0)
                <button type="button" wire:click="markAllRead" wire:loading.attr="disabled"
                        class="text-[11px] font-bold text-brand-600 transition-colors hover:text-brand-700 dark:text-brand-400">
                    خواندن همه
                </button>
            @endif
        </div>

        <div class="max-h-96 overflow-y-auto">
            @forelse($latest as $item)
                <button type="button" wire:click="open('{{ $item['key'] }}', @js($item['url']))"
                        @class(['flex w-full items-start gap-3 border-b border-zinc-50 px-4 py-3 text-start transition-colors hover:bg-zinc-50 dark:border-zinc-800/60 dark:hover:bg-zinc-800/50',
                            !$item['read'] ? 'bg-brand-500/5' : ''])
                        role="menuitem">
                    @php($kind = \App\Support\AdminNotifier::KINDS[$item['kind']] ?? \App\Support\AdminNotifier::KINDS['purchase'])
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-xl {{ $kind['classes'] }}">
                        <x-icon :name="$kind['icon']" class="size-4" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center gap-2">
                            <span class="truncate text-xs font-black text-zinc-800 dark:text-zinc-100">{{ $item['title'] }}</span>
                            @if(!$item['read'])
                                <span class="size-2 shrink-0 rounded-full bg-brand-500" aria-hidden="true"></span>
                            @endif
                        </span>
                        <span class="mt-0.5 line-clamp-2 block text-[11px] leading-5 text-zinc-500 dark:text-zinc-400">{{ $item['body'] }}</span>
                        <span class="mt-1 block text-[10px] text-zinc-400 dark:text-zinc-500">
                            {{ \Carbon\Carbon::createFromTimestamp($item['at'])->locale('fa')->diffForHumans() }}
                        </span>
                    </span>
                </button>
            @empty
                <div class="flex flex-col items-center gap-2 px-4 py-10 text-center">
                    <span class="flex size-12 items-center justify-center rounded-2xl bg-zinc-100 text-zinc-400 dark:bg-zinc-800">
                        <x-icon name="bell" class="size-6" />
                    </span>
                    <p class="text-xs font-bold text-zinc-500 dark:text-zinc-400">هنوز نوتیفی ندارید</p>
                    <p class="text-[11px] text-zinc-400 dark:text-zinc-500">خریدها، پیام‌ها، ثبت‌نام‌ها و انقضای لایسنس‌ها همین‌جا می‌آیند</p>
                </div>
            @endforelse
        </div>

        {{-- فعال‌سازی نوتیفیکیشن سیستمی --}}
        <div class="border-t border-zinc-100 bg-zinc-50/60 px-4 py-3 dark:border-zinc-800 dark:bg-zinc-800/40">
            @if(!$pushReady)
                <p class="text-[11px] leading-5 text-zinc-500 dark:text-zinc-400">
                    برای نوتیفیکیشن سیستمی، کتابخانهٔ Web Push باید روی هاست موجود باشد (فایل‌های vendor).
                    کلیدهای VAPID به‌صورت خودکار ساخته می‌شوند — نیازی به دستور ترمینال نیست.
                </p>
            @else
                <button type="button" id="enable-push-btn" data-subscribed="{{ $pushSubscribed ? '1' : '0' }}"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-500 px-3 py-2 text-xs font-black text-white transition-colors hover:bg-brand-600">
                    <x-icon name="bell" class="size-4" />
                    {{ $pushSubscribed ? 'نوتیفیکیشن سیستمی فعال است — مدیریت' : 'فعال‌سازی نوتیفیکیشن سیستمی (ویندوز/گوشی)' }}
                </button>
            @endif
        </div>

        <a href="{{ route('admin.notifications.index') }}" wire:navigate @click="open = false"
           class="block bg-white px-4 py-3 text-center text-xs font-black text-zinc-600 transition-colors hover:bg-zinc-50 dark:bg-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800/60">
            مشاهدهٔ همهٔ نوتیفیکیشن‌ها
        </a>
    </div>
</div>

@script
<script>
    // ===== Task 105 — پل رویداد لایووایر → نوتیفیکیشن سیستمی (OS) =====
    window.addEventListener('admin-notify', (event) => {
        const p = event.detail?.payload || {};

        // توست داخل پنل (مستقل از مجوز مرورگر)
        if (window.Alpine && window.Alpine.store && window.Alpine.store('toasts')) {
            window.Alpine.store('toasts').push(p.title + (p.body ? ' — ' + p.body : ''), 'info');
        }

        // نوتیفیکیشن سیستمی وقتی مجوز داده شده باشد
        if (window.Notification && Notification.permission === 'granted' && navigator.serviceWorker) {
            navigator.serviceWorker.ready.then((reg) => {
                reg.showNotification(p.title || 'آپدیت‌سنتر', {
                    body: p.body || '',
                    tag: 'panel-' + (p.at || Date.now()),
                    icon: '/favicon.svg',
                    badge: '/favicon.svg',
                    data: { url: p.url || '/admin' },
                });
            }).catch(() => {});
        }
    });

    // ===== فعال‌سازی Web Push (VAPID) =====
    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const raw = window.atob(base64);
        const output = new Uint8Array(raw.length);
        for (let i = 0; i < raw.length; ++i) output[i] = raw.charCodeAt(i);
        return output;
    }

    const enableBtn = document.getElementById('enable-push-btn');
    // وضعیت pushReady به‌صورت سمت‌سرور چاپ می‌شود (true/false)؛
    // استفاده از فلش PHP داخل جاوااسکریپت باعث SyntaxError می‌شود.
    if (enableBtn && {{ $pushReady ? 'true' : 'false' }}) {
        enableBtn.addEventListener('click', async () => {
            try {
                if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
                    alert('مرورگر شما از نوتیفیکیشن سیستمی پشتیبانی نمی‌کند.');
                    return;
                }
                const reg = await navigator.serviceWorker.register('/sw.js');
                await navigator.serviceWorker.ready;

                let perm = Notification.permission;
                if (perm !== 'granted') perm = await Notification.requestPermission();
                if (perm !== 'granted') return;

                const key = document.querySelector('meta[name="vapid-public-key"]')?.content;
                if (!key) return;

                const sub = await reg.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(key),
                });

                const res = await fetch('/admin/notifications/push/subscribe', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify(sub.toJSON()),
                });

                if (res.ok) {
                    enableBtn.textContent = 'نوتیفیکیشن سیستمی فعال شد — از این به بعد حتی با تبِ بسته می‌آید.';
                    window.dispatchEvent(new CustomEvent('toast', { detail: { message: 'نوتیفیکیشن سیستمی فعال شد.', type: 'success' } }));
                }
            } catch (e) {
                window.dispatchEvent(new CustomEvent('toast', { detail: { message: 'فعال‌سازی نوتیف سیستمی ناموفق بود.', type: 'error' } }));
            }
        });
    }
</script>
@endscript
