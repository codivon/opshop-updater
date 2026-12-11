<?php

namespace App\Http\Middleware;

use App\Support\Fpc;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Task 105 — میان‌افزار کش صفحهٔ کامل
 *
 * جریان: درخواست GET مهمان به مسیر لیست‌سفید → اگر فایل کش معتبر باشد، پاسخ
 * همان فایل برگردانده می‌شود (بدون اجرای route و Livewire)؛ توکن CSRF صفحهٔ
 * کش‌شده با توکن سشن فعلی جایگزین می‌شود تا تعامل‌ها (فرم‌ها/Livewire) هرگز
 * 419 نگیرند. در غیر این‌صورت پاسخ رندر می‌شود و برای مهمان‌ها ذخیره می‌گردد.
 *
 * جایگاه در پایلاین: انتهای گروه web (بعد از session/csrf) — append در bootstrap/app.php
 */
class FullPageCache
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->shouldCache($request)) {
            $response = $next($request);
            $response->headers->set(Fpc::HEADER, 'BYPASS');

            return $response;
        }

        $key = Fpc::key($request);

        // ---------- HIT ----------
        $cached = Fpc::get($key);

        if ($cached !== null) {
            [$html, $csrf] = $cached;

            $current = csrf_token();

            if ($csrf !== '' && $current !== '' && $csrf !== $current && str_contains($html, $csrf)) {
                $html = str_replace($csrf, $current, $html);
            }

            $response = response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
            $response->headers->set(Fpc::HEADER, 'HIT');

            return $response;
        }

        // ---------- MISS ----------
        $response = $next($request);

        if (
            $response->getStatusCode() === 200
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && ! session('errors')?->isNotEmpty()
            && ! session()->has(['status', 'success', 'error', 'warning', 'info'])
        ) {
            Fpc::put($key, (string) $response->getContent(), csrf_token() ?? '');
            $response->headers->set(Fpc::HEADER, 'MISS');
        } else {
            $response->headers->set(Fpc::HEADER, 'SKIP');
        }

        return $response;
    }

    private function shouldCache(Request $request): bool
    {
        if (! Fpc::enabled() || ! $request->isMethod('GET')) {
            return false;
        }

        // Ajax / Livewire update / پیش‌بارگذاری‌های غیرناوبری
        if ($request->ajax() || $request->wantsJson() || $request->hasHeader('X-Livewire')) {
            return false;
        }

        // کاربرِ واردشده (مدیر یا مشتری) → همیشه زنده
        if (auth('web')->check() || auth('customer')->check()) {
            return false;
        }

        // فقط مسیرهای لیست‌سفید فروشگاه
        return Fpc::isCacheablePath($request->path());
    }
}
