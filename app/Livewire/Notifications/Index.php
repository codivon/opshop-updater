<?php

namespace App\Livewire\Notifications;

use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\PushSubscription;
use App\Services\WebPushService;
use App\Support\AdminNotifier;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Task 105 — صفحهٔ کامل نوتیفیکیشن‌های مدیر (/admin/notifications)
 * فیلتر بر اساس نوع رویداد + علامت‌گذاری خوانده‌نشده/همه + کارت وضعیت نوتیف سیستمی
 */
#[Layout('components.layouts.app')]
#[Title('نوتیفیکیشن‌ها')]
class Index extends Component
{
    use AuthorizesAdmin;
    use WithPagination;

    public string $kind = 'all';

    public bool $pushReady = false;

    public int $pushSubscriptions = 0;

    public function mount(): void
    {
        $this->pushReady = WebPushService::available();
        $this->pushSubscriptions = PushSubscription::query()->where('user_id', Auth::id())->count();
    }

    public function setKind(string $kind): void
    {
        $this->kind = $kind;
        $this->resetPage();
    }

    public function markAllRead(): void
    {
        Auth::user()->unreadNotifications->markAsRead();
    }

    public function open(string $key, ?string $url = null): void
    {
        Auth::user()->notifications()->where('id', $key)->update(['read_at' => now()]);

        if ($url) {
            $this->redirect($url, navigate: true);

            return;
        }

        $this->resetPage();
    }

    public function render()
    {
        $user = Auth::user();

        $query = $user->notifications();

        if ($this->kind !== 'all') {
            $query = $query->where('data->kind', $this->kind);
        }

        $notifications = $query->latest()->paginate(15);

        $counts = [];
        foreach (array_keys(AdminNotifier::KINDS) as $k) {
            $counts[$k] = $user->notifications()->where('data->kind', $k)->count();
        }

        return view('livewire.notifications.index', [
            'notifications' => $notifications,
            'counts' => $counts,
            'unread' => $user->unreadNotifications()->count(),
        ]);
    }
}
