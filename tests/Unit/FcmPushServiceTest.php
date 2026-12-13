<?php

namespace Tests\Unit;

use App\Models\MobilePushDevice;
use App\Services\FcmPushService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use ReflectionMethod;
use Tests\TestCase;

class FcmPushServiceTest extends TestCase
{
    public function test_android_messages_use_the_native_high_priority_notification_channel(): void
    {
        $message = $this->messageFor('android');

        $this->assertSame(
            ['title' => 'Перевірка', 'body' => 'Push працює'],
            $message['notification'],
        );
        $this->assertSame('high', $message['android']['priority']);
        $this->assertSame('86400s', $message['android']['ttl']);
        $this->assertSame(
            'omc_crm_high_importance',
            $message['android']['notification']['channel_id'],
        );
        $this->assertSame('default', $message['android']['notification']['sound']);
        $this->assertTrue($message['android']['notification']['default_vibrate_timings']);
        $this->assertSame('42', $message['data']['announcement_id']);
    }

    public function test_ios_messages_keep_native_notification_payload(): void
    {
        $message = $this->messageFor('ios');

        $this->assertSame(
            ['title' => 'Перевірка', 'body' => 'Push працює'],
            $message['notification'],
        );
        $this->assertSame('10', $message['apns']['headers']['apns-priority']);
        $this->assertSame('42', $message['data']['announcement_id']);
    }

    public function test_macos_alert_uses_its_own_topic_without_exposing_content_or_setting_badges(): void
    {
        $message = $this->messageFor('macos', [
            'type' => 'app_announcement',
            'announcement_id' => 42,
            'link_url' => 'https://example.test/private',
            'private_preview' => 'Не показувати',
        ]);

        $this->assertSame([
            'title' => 'ОМЦ CRM',
            'body' => 'Нове сповіщення. Відкрийте ОМЦ CRM, щоб переглянути.',
        ], $message['notification']);
        $this->assertSame(['type' => 'app_announcement', 'announcement_id' => '42'], $message['data']);
        $this->assertSame([
            'apns-push-type' => 'alert',
            'apns-priority' => '10',
            'apns-topic' => 'ua.pl.omc.omcMac',
        ], $message['apns']['headers']);
        $this->assertSame(['alert' => $message['notification'], 'sound' => 'default'], $message['apns']['payload']['aps']);
        $this->assertArrayNotHasKey('webpush', $message);
        $this->assertArrayNotHasKey('android', $message);
    }

    public function test_unregistered_device_is_reported_without_aborting_dispatch(): void
    {
        config(['services.firebase.project_id' => 'test-project']);
        Http::preventStrayRequests();
        Http::fake([
            'https://fcm.googleapis.com/v1/projects/test-project/messages:send' => Http::response([
                'error' => ['details' => [['errorCode' => 'UNREGISTERED']]],
            ], 404),
        ]);

        $service = app(FcmPushService::class);
        $post = new ReflectionMethod(FcmPushService::class, 'postMessage');
        $unregistered = new ReflectionMethod(FcmPushService::class, 'isUnregistered');
        $message = $this->messageFor('macos');
        $response = $post->invoke($service, $message, 'test-auth-token');

        $this->assertSame(404, $response->status());
        $this->assertTrue($unregistered->invoke($service, $response));
        Http::assertSent(fn ($request) => $request['message']['apns']['headers']['apns-topic'] === 'ua.pl.omc.omcMac');
    }

    public function test_fcm_service_failure_still_propagates_to_delivery_jobs(): void
    {
        config(['services.firebase.project_id' => 'test-project']);
        Http::preventStrayRequests();
        Http::fake([
            'https://fcm.googleapis.com/v1/projects/test-project/messages:send' => Http::response([
                'error' => ['status' => 'UNAVAILABLE'],
            ], 503),
        ]);

        $this->expectException(RequestException::class);
        $post = new ReflectionMethod(FcmPushService::class, 'postMessage');
        $post->invoke(app(FcmPushService::class), $this->messageFor('macos'), 'test-auth-token');
    }

    private function messageFor(string $platform, array $data = ['announcement_id' => 42]): array
    {
        $device = new MobilePushDevice([
            'token' => 'test-token',
            'platform' => $platform,
        ]);
        $method = new ReflectionMethod(FcmPushService::class, 'messageForDevice');

        return $method->invoke(
            app(FcmPushService::class),
            $device,
            'Перевірка',
            'Push працює',
            $data,
        );
    }
}
