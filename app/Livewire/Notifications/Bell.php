<?php

namespace App\Livewire\Notifications;

use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\PushSubscription;
use App\Services\WebPushService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Task 105 — زنگ نوتیفیکیشن پنل مدیریت (تاپ‌بار)
 *  - شمارش خوانده‌نشده‌ها + ۸ نوتیف آخر (dropdown آلپاین)
 *  - wire:poll هر ۱۵ ثانیه؛ اگر رویداد جدید آمده باشد، مرورگرِ
 *    «admin-notify» dispatch می‌شود → JS نوتیفیکیشن سیستمی (OS) نشان می‌دهد
 *  - دکمهٔ فعال‌سازی نوتیفیکیشن سیستمی (Web Push با VAPID — حتی با تب بسته)
 */
class Bell extends Component
{
    use AuthorizesAdmin;

    /** آخرین timestamp دیده‌شده — بین پول‌ها در state لایووایر می‌ماند */
    public ?int $lastSeenAt = null;

    public int $unreadCount = 0;

    public array $latest = [];

    public bool $pushReady = false; // کلید VAPID تنظیم شده؟

    public bool $pushSubscribed = false; // این مدیر حداقل یک اشتراک سیستمی دارد؟

    public function mount(): void
    {
        $this->pushReady = WebPushService::available();
        $this->pushSubscribed = (bool) PushSubscription::query()->where('user_id', Auth::id())->exists();
        $this->load();
    }

    /** هر ۱۵ ثانیه — state تازه می‌شود و رویدادِ جدید به مرورگر اعلام می‌گردد */
    public function pollNow(): void
    {
        $this->load();

        $newest = $this->latest[0] ?? null;

        if ($this->lastSeenAt !== null && $newest !== null && ($newest['at'] ?? 0) > $this->lastSeenAt) {
            // به مرورگر: نوتیفیکیشن سیستمی (OS) + توست داخل پنل
            $this->dispatch('admin-notify', payload: $newest);
        }

        $this->lastSeenAt = max($this->lastSeenAt ?? 0, now()->timestamp);
    }

    private function load(): void
    {
        $user = Auth::user();

        $this->unreadCount = $user->unreadNotifications()->count();

        $this->latest = $user->notifications()
            ->latest()
            ->take(8)
            ->get()
            ->map(fn ($n) => [
                'key' => (string) $n->id,
                'kind' => $n->data['kind'] ?? 'purchase',
                'title' => $n->data['title'] ?? 'رویداد',
                'body' => $n->data['body'] ?? '',
                'url' => $n->data['url'] ?? null,
                'at' => (int) ($n->data['at'] ?? $n->created_at?->timestamp ?? 0),
                'read' => $n->read_at !== null,
            ])
            ->all();
    }

    public function markRead(string $key): void
    {
        Auth::user()->notifications()->where('id', $key)->update(['read_at' => now()]);
        $this->load();
    }

    public function markAllRead(): void
    {
        Auth::user()->unreadNotifications->markAsRead();
        $this->load();
    }

    public function open(string $key, ?string $url = null): void
    {
        $this->markRead($key);

        if ($url) {
            $this->redirect($url, navigate: true);

            return;
        }

        $this->redirect(route('admin.notifications.index'), navigate: true);
    }

    public function render()
    {
        return view('livewire.notifications.bell');
    }
}
