<?php

namespace App\Http\Controllers\Back;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Task 105 — ثبت/حذف اشتراک Web Push نوتیفیکیشن سیستمی مدیران
 * (فرانت: service worker → pushManager.subscribe → POST اینجا)
 *
 * یکتایی/lookup با endpoint_hash (هش sha256) انجام می‌شود؛ ستون endpoint
 * طول نامحدود (TEXT) دارد و روی هاست با سقف ۱۰۰۰ بایتی کلید، ایندکس‌پذیر نیست.
 */
class PushSubscriptionController extends Controller
{
    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'url', 'max:500'],
            'keys.p256dh' => ['required', 'string', 'max:500'],
            'keys.auth' => ['required', 'string', 'max:500'],
        ]);

        PushSubscription::query()->updateOrCreate(
            ['endpoint_hash' => PushSubscription::hashEndpoint($validated['endpoint'])],
            [
                'user_id' => $request->user()->id,
                'endpoint' => $validated['endpoint'],
                'p256dh' => $validated['keys']['p256dh'],
                'auth' => $validated['keys']['auth'],
                'user_agent' => substr((string) $request->userAgent(), 0, 300),
            ]
        );

        return response()->json(['ok' => true]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $endpoint = (string) $request->input('endpoint', '');

        if ($endpoint !== '') {
            PushSubscription::query()
                ->where('endpoint_hash', PushSubscription::hashEndpoint($endpoint))
                ->where('user_id', $request->user()->id)
                ->delete();
        }

        return response()->json(['ok' => true]);
    }
}
