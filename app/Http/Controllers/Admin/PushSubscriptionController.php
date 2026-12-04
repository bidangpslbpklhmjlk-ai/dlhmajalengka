<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\OneSignalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PushSubscriptionController extends Controller
{
    private function admin(): Admin
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        return $admin;
    }

    public function config(OneSignalService $oneSignal): JsonResponse
    {
        $admin = $this->admin();

        return response()->json([
            'enabled' => $oneSignal->enabled(),
            'appId' => $oneSignal->appId(),
            'externalId' => (string) $admin->getKey(),
            'serviceWorkerPath' => '/OneSignalSDKWorker.js',
            'serviceWorkerScope' => '/',
        ]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $admin = $this->admin();

        $validated = $request->validate([
            'subscription_id' => ['required', 'string', 'max:255'],
        ]);

        $subscriptions = collect((array) ($admin->push_subscriptions ?? []))
            ->filter(fn ($item) => is_array($item) && ! empty($item['subscription_id']))
            ->keyBy(fn (array $item) => (string) $item['subscription_id']);

        $subscriptionId = (string) $validated['subscription_id'];

        $subscriptions[$subscriptionId] = [
            'subscription_id' => $subscriptionId,
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'updated_at' => now()->toIso8601String(),
        ];

        $admin->push_subscriptions = $subscriptions->values()->all();
        $admin->save();

        return response()->json(['ok' => true]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $admin = $this->admin();

        $validated = $request->validate([
            'subscription_id' => ['required', 'string', 'max:255'],
        ]);

        $subscriptionId = (string) $validated['subscription_id'];

        $admin->push_subscriptions = collect((array) ($admin->push_subscriptions ?? []))
            ->filter(fn ($item) => is_array($item) && ($item['subscription_id'] ?? null) !== $subscriptionId)
            ->values()
            ->all();
        $admin->save();

        return response()->json(['ok' => true]);
    }
}
