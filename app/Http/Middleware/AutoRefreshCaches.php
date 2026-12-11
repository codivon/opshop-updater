<?php

namespace App\Http\Middleware;

use App\Support\AutoCacheRefresh;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Task 105c — نوسازی خودکار کش‌های runtime بعد از deploy
 * (هاست بدون ترمینال: بعد از git pull، اولین درخواست کش کانفیگ کهنه را از نو می‌سازد)
 * هزینهٔ عادی: چند فراخوانی stat + مقایسهٔ فایل state — عملاً رایگان.
 */
class AutoRefreshCaches
{
    public function handle(Request $request, Closure $next): Response
    {
        AutoCacheRefresh::maybeRun();

        return $next($request);
    }
}
