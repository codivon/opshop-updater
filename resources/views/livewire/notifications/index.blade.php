{{-- Task 105 — صفحهٔ کامل نوتیفیکیشن‌های مدیر --}}
<div class="space-y-6" wire:poll.15s>

    {{-- سربرگ --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-black text-zinc-900 dark:text-zinc-50">نوتیفیکیشن‌ها</h2>
            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">همهٔ رویدادهای سیستم: خریدها، پیام‌ها، تیکت‌ها، ثبت‌نام‌ها، اشتراک‌ها و انقضای لایسنس‌ها</p>
        </div>
        @if($unread > 0)
            <x-btn variant="secondary" size="sm" icon="check-check" wire:click="markAllRead" wire:loading.attr="disabled">
                علامت‌گذاری همه به‌عنوان خوانده‌شده
            </x-btn>
        @endif
    </div>

    {{-- نوتیفیکیشن سیستمی --}}
    <div class="card flex flex-wrap items-center justify-between gap-3 p-4">
        <div class="flex items-start gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-brand-100 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                <x-icon name="bell" class="size-5" />
            </span>
            <div>
                <p class="text-sm font-black text-zinc-800 dark:text-zinc-100">نوتیفیکیشن سیستمی (ویندوز / گوشی)</p>
                @if(! $pushReady)
                    <p class="mt-1 text-xs leading-5 text-zinc-500 dark:text-zinc-400">
                        کلیدهای VAPID هنوز ساخته نشده‌اند — روی سرور اجرا کنید:
                        <code class="rounded bg-zinc-100 px-1.5 py-0.5 font-mono text-[11px] text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300" dir="ltr">php artisan notifications:vapid</code>
                    </p>
                @elseif($pushSubscriptions === 0)
                    <p class="mt-1 text-xs leading-5 text-zinc-500 dark:text-zinc-400">
                        از زنگ نوتیف در نوار بالا دکمهٔ «فعال‌سازی نوتیفیکیشن سیستمی» را بزنید تا رویدادها حتی با تبِ بسته در نوتیفیکیشن دستگاه ظاهر شوند.
                    </p>
                @else
                    <p class="mt-1 text-xs leading-5 text-emerald-600 dark:text-emerald-400">فعال است — این دستگاه/مرورگر رویدادهای جدید را در نوتیفیکیشن سیستم نشان می‌دهد.</p>
                @endif
            </div>
        </div>
        <span class="rounded-full bg-zinc-100 px-3 py-1 text-[11px] font-black text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
            {{ fa_num($pushSubscriptions) }} دستگاه ثبت‌شده
        </span>
    </div>

    {{-- فیلتر نوع رویداد --}}
    <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="فیلتر نوع رویداد">
        @php($allCount = array_sum($counts))
        <button type="button" wire:click="setKind('all')" role="tab"
                @class(['rounded-full px-3.5 py-1.5 text-xs font-black transition-colors',
                    $kind === 'all' ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700'])
                aria-selected="{{ $kind === 'all' ? 'true' : 'false' }}">
            همه {{ $allCount > 0 ? '(' . fa_num($allCount) . ')' : '' }}
        </button>
        @foreach(\App\Support\AdminNotifier::KINDS as $kindKey => $kindMeta)
            <button type="button" wire:click="setKind('{{ $kindKey }}')" role="tab"
                    @class(['rounded-full px-3.5 py-1.5 text-xs font-black transition-colors',
                        $kind === $kindKey ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700'])
                    aria-selected="{{ $kind === $kindKey ? 'true' : 'false' }}">
                {{ $kindMeta['label'] }} {{ ($counts[$kindKey] ?? 0) > 0 ? '(' . fa_num($counts[$kindKey]) . ')' : '' }}
            </button>
        @endforeach
    </div>

    {{-- لیست --}}
    <div class="card overflow-hidden p-0">
        @forelse($notifications as $n)
            @php($data = $n->data)
            @php($kindMeta = \App\Support\AdminNotifier::KINDS[$data['kind'] ?? 'purchase'] ?? \App\Support\AdminNotifier::KINDS['purchase'])
            <div @class(['flex items-start gap-3 border-b border-zinc-100 px-4 py-4 dark:border-zinc-800 sm:px-5',
                    $n->read_at === null ? 'bg-brand-500/5' : ''])>
                <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl {{ $kindMeta['classes'] }}">
                    <x-icon :name="$kindMeta['icon']" class="size-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="text-sm font-black text-zinc-900 dark:text-zinc-50">{{ $data['title'] ?? 'رویداد' }}</p>
                        <span class="rounded-full bg-zinc-100 px-2 py-0.5 text-[10px] font-bold text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">{{ $kindMeta['label'] }}</span>
                        @if($n->read_at === null)
                            <span class="rounded-full bg-brand-100 px-2 py-0.5 text-[10px] font-black text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">جدید</span>
                        @endif
                    </div>
                    <p class="mt-1 text-xs leading-6 text-zinc-600 dark:text-zinc-300">{{ $data['body'] ?? '' }}</p>
                    <div class="mt-2 flex items-center gap-3">
                        <span class="text-[11px] text-zinc-400 dark:text-zinc-500">
                            {{ \Carbon\Carbon::createFromTimestamp($data['at'] ?? $n->created_at?->timestamp ?? 0)->locale('fa')->diffForHumans() }}
                        </span>
                        @if(isset($data['url']) && $data['url'])
                            <button type="button" wire:click="open('{{ $n->id }}', @js($data['url']))"
                                    class="text-[11px] font-black text-brand-600 transition-colors hover:text-brand-700 dark:text-brand-400">
                                مشاهده ←
                            </button>
                        @endif
                        @if($n->read_at === null)
                            <button type="button" wire:click="open('{{ $n->id }}')"
                                    class="text-[11px] font-bold text-zinc-400 transition-colors hover:text-zinc-600 dark:text-zinc-500 dark:hover:text-zinc-300">
                                علامت‌گذاری خوانده‌شده
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="flex flex-col items-center gap-3 px-4 py-16 text-center">
                <span class="flex size-14 items-center justify-center rounded-3xl bg-zinc-100 text-zinc-400 dark:bg-zinc-800">
                    <x-icon name="bell" class="size-7" />
                </span>
                <p class="text-sm font-black text-zinc-600 dark:text-zinc-300">نوتیفی در این دسته ندارید</p>
                <p class="max-w-sm text-xs leading-6 text-zinc-400 dark:text-zinc-500">
                    به‌محض وقوع رویداد (خرید، پیام، تیکت، ثبت‌نام، اشتراک یا انقضای لایسنس) این‌جا نمایش داده می‌شود.
                </p>
            </div>
        @endforelse
    </div>

    {{-- صفحه‌بندی --}}
    @if($notifications->hasPages())
        <div class="flex items-center justify-center">
            {{ $notifications->links() }}
        </div>
    @endif
</div>
