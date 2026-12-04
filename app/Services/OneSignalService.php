<?php

namespace App\Services;

use App\Models\Admin;
use Illuminate\Support\Facades\Http;
use Throwable;

class OneSignalService
{
    public function enabled(): bool
    {
        return filled(config('services.onesignal.app_id'))
            && filled(config('services.onesignal.rest_api_key'));
    }

    public function appId(): ?string
    {
        $appId = config('services.onesignal.app_id');

        return filled($appId) ? (string) $appId : null;
    }

    /**
     * Kirim push ke semua subscription aktif milik admin penerima.
     *
     * @param array<int, Admin> $admins
     * @param array<string, mixed> $data
     */
    public function sendToAdmins(iterable $admins, string $title, string $message, array $data = []): void
    {
        if (! $this->enabled()) {
            return;
        }

        $ids = [];

        foreach ($admins as $admin) {
            if (! $admin instanceof Admin) {
                continue;
            }

            foreach ((array) ($admin->push_subscriptions ?? []) as $subscription) {
                $id = is_array($subscription) ? ($subscription['subscription_id'] ?? null) : null;

                if (is_string($id) && $id !== '') {
                    $ids[] = $id;
                }
            }
        }

        $ids = array_values(array_unique($ids));

        if ($ids === []) {
            return;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Key ' . config('services.onesignal.rest_api_key'),
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])->post(rtrim((string) config('services.onesignal.api_url'), '/') . '/notifications?c=push', [
                'app_id' => $this->appId(),
                'include_subscription_ids' => $ids,
                'target_channel' => 'push',
                'headings' => ['en' => $title, 'id' => $title],
                'contents' => ['en' => $message, 'id' => $message],
                'url' => $data['url'] ?? null,
                'data' => $data,
            ]);

            if ($response->failed()) {
                report(new \RuntimeException('OneSignal push gagal: ' . $response->status() . ' ' . $response->body()));
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
