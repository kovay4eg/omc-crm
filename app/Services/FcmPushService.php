<?php

namespace App\Services;

use App\Models\AppAnnouncement;
use App\Models\MobilePushDevice;
use App\Models\User;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class FcmPushService
{
    private const MACOS_APNS_TOPIC = 'ua.pl.omc.omcMac';

    public function configured(): bool
    {
        return $this->projectId() !== null && $this->credentialsPath() !== null;
    }

    public function sendAnnouncement(AppAnnouncement $announcement): array
    {
        if (! $this->configured()) {
            return ['sent' => 0, 'failed' => 0, 'skipped' => true];
        }

        $credentials = new ServiceAccountCredentials(
            ['https://www.googleapis.com/auth/firebase.messaging'],
            $this->credentialsPath(),
        );
        $authToken = $credentials->fetchAuthToken()['access_token'] ?? null;
        if (! is_string($authToken) || $authToken === '') {
            return ['sent' => 0, 'failed' => 1, 'skipped' => false];
        }

        $result = ['sent' => 0, 'failed' => 0, 'skipped' => false];
        MobilePushDevice::query()
            ->where(fn ($query) => $query
                ->whereNull('preferences')
                ->orWhereNull('preferences->push_system')
                ->orWhereJsonContains('preferences->push_system', true))
            ->chunkById(100, function ($devices) use ($announcement, $authToken, &$result): void {
                foreach ($devices as $device) {
                    $response = $this->sendToDevice($announcement, $device, $authToken);
                    if ($response->successful()) {
                        $result['sent']++;

                        continue;
                    }
                    $result['failed']++;
                    if ($this->isUnregistered($response)) {
                        $device->delete();
                    }
                }
            });

        $announcement->forceFill(['push_sent_at' => now()])->save();

        return $result;
    }

    public function sendToUser(
        User $user,
        string $title,
        string $body,
        array $data = [],
        string $preference = 'push_support',
    ): array {
        if (! $this->configured()) {
            return ['sent' => 0, 'failed' => 0, 'skipped' => true];
        }

        $credentials = new ServiceAccountCredentials(
            ['https://www.googleapis.com/auth/firebase.messaging'],
            $this->credentialsPath(),
        );
        $authToken = $credentials->fetchAuthToken()['access_token'] ?? null;
        if (! is_string($authToken) || $authToken === '') {
            return ['sent' => 0, 'failed' => 1, 'skipped' => false];
        }

        $result = ['sent' => 0, 'failed' => 0, 'skipped' => false];
        MobilePushDevice::query()
            ->where('user_id', $user->id)
            ->where(fn ($query) => $query
                ->whereNull('preferences')
                ->orWhereNull('preferences->'.$preference)
                ->orWhereJsonContains('preferences->'.$preference, true))
            ->each(function (MobilePushDevice $device) use ($title, $body, $data, $authToken, &$result): void {
                $response = $this->postMessage($this->messageForDevice($device, $title, $body, $data), $authToken);
                $response->successful() ? $result['sent']++ : $result['failed']++;
                if ($this->isUnregistered($response)) {
                    $device->delete();
                }
            });

        return $result;
    }

    private function sendToDevice(
        AppAnnouncement $announcement,
        MobilePushDevice $device,
        string $authToken,
    ): Response {
        return $this->postMessage($this->messageForDevice(
            $device,
            $announcement->title,
            str($announcement->body)->stripTags()->limit(220)->toString(),
            [
                'type' => 'app_announcement',
                'announcement_id' => (string) $announcement->id,
                'link_url' => (string) ($announcement->link_url ?? ''),
            ],
        ), $authToken);
    }

    private function postMessage(array $message, string $authToken): Response
    {
        $response = Http::withToken($authToken)
            ->acceptJson()
            ->timeout(15)
            ->retry(2, 250, throw: false)
            ->post(
                'https://fcm.googleapis.com/v1/projects/'.$this->projectId().'/messages:send',
                ['message' => $message],
            );

        // A stale device can be removed during fan-out; keep the existing
        // exception behavior for other failures so jobs don't mark them sent.
        if ($response->failed() && ! $this->isUnregistered($response)) {
            $response->throw();
        }

        return $response;
    }

    private function messageForDevice(
        MobilePushDevice $device,
        string $title,
        string $body,
        array $data = [],
    ): array {
        $stringData = collect($data)
            ->map(fn (mixed $value): string => (string) $value)
            ->all();

        if ($device->platform === 'macos') {
            // Banner previews can be displayed on a shared or locked Mac.
            // Content, links and unread counts are fetched in the unlocked CRM.
            $navigation = collect($stringData)->only(['type', 'announcement_id', 'conversation_id', 'folder', 'uid'])->all();
            $notification = [
                'title' => 'ОМЦ CRM',
                'body' => ($navigation['type'] ?? null) === 'push_delivery_check'
                    ? 'Отримано контрольне push-сповіщення.'
                    : 'Нове сповіщення. Відкрийте ОМЦ CRM, щоб переглянути.',
            ];

            return [
                'token' => $device->token,
                'notification' => $notification,
                ...($navigation === [] ? [] : ['data' => $navigation]),
                'apns' => [
                    'headers' => [
                        'apns-push-type' => 'alert',
                        'apns-priority' => '10',
                        'apns-topic' => self::MACOS_APNS_TOPIC,
                    ],
                    'payload' => ['aps' => ['alert' => $notification, 'sound' => 'default']],
                ],
            ];
        }

        if ($device->platform === 'android') {
            return [
                'token' => $device->token,
                'notification' => ['title' => $title, 'body' => $body],
                'data' => $stringData,
                'android' => [
                    'priority' => 'high',
                    'ttl' => '86400s',
                    'notification' => [
                        'channel_id' => 'omc_crm_high_importance',
                        'sound' => 'default',
                        'default_vibrate_timings' => true,
                    ],
                ],
            ];
        }

        $message = [
            'token' => $device->token,
            'notification' => ['title' => $title, 'body' => $body],
            'data' => $stringData,
        ];

        if ($device->platform === 'ios') {
            $message['apns'] = [
                'headers' => ['apns-priority' => '10'],
                'payload' => ['aps' => ['sound' => 'default', 'badge' => 1]],
            ];
        }

        if ($device->platform === 'web') {
            $message['webpush'] = [
                'fcm_options' => ['link' => url('/admin/admin-pro-mail')],
                'notification' => ['icon' => url('/images/omc-logo.png')],
            ];
        }

        return $message;
    }

    private function isUnregistered(Response $response): bool
    {
        return collect($response->json('error.details', []))
            ->contains(fn (mixed $detail): bool => is_array($detail) && ($detail['errorCode'] ?? null) === 'UNREGISTERED');
    }

    private function projectId(): ?string
    {
        $value = config('services.firebase.project_id');

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function credentialsPath(): ?string
    {
        $configured = config('services.firebase.credentials');
        if (! is_string($configured) || $configured === '') {
            return null;
        }
        $path = str_starts_with($configured, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $configured)
            ? $configured
            : base_path($configured);

        return is_file($path) ? $path : null;
    }
}
