<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Mail\NewRegistrationNotification;
use App\Models\Event;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RequestBudgetAndPublicMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_accepts_an_upcoming_event_and_queues_only_one_notification(): void
    {
        Mail::fake();
        $event = $this->event([
            'has_registration_button' => true,
            'registration_type' => 'internal',
            'notify_email' => 'team@example.test',
        ]);
        $form = [
            'event_id' => $event->id,
            'name' => 'Тестовий учасник',
            'email' => 'guest@example.test',
            'phone' => '+380500000000',
        ];

        $this->postJson('/api/register', $form)->assertCreated();
        $this->postJson('/api/register', $form)->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertSame(1, $event->registrations()->count());
        Mail::assertQueued(NewRegistrationNotification::class, fn (NewRegistrationNotification $mail): bool => $mail->hasTo('team@example.test') && $mail->event->is($event) && $mail->afterCommit === true);
        Mail::assertQueuedCount(1);
        Mail::assertNothingSent();
    }

    public function test_past_event_registration_is_closed_and_attempts_have_a_small_budget(): void
    {
        Mail::fake();
        $event = $this->event([
            'event_date' => today()->subDay(),
            'has_registration_button' => true,
            'registration_type' => 'internal',
            'notify_email' => 'team@example.test',
        ]);
        $form = [
            'event_id' => $event->id,
            'name' => 'Тестовий учасник',
            'email' => 'guest@example.test',
            'phone' => '+380500000000',
        ];

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->postJson('/api/register', $form)->assertUnprocessable()->assertJsonValidationErrors('event_id');
        }

        $this->postJson('/api/register', $form)->assertTooManyRequests()->assertHeader('Retry-After');
        $this->assertSame(0, $event->registrations()->count());
        Mail::assertNothingOutgoing();
    }

    public function test_sensitive_route_budgets_preserve_auth_and_distinguish_reads_and_sends(): void
    {
        $expected = [
            ['POST', '/api/v1/auth/two-factor/prepare', 'crm-two-factor'],
            ['POST', '/api/v1/auth/two-factor/confirm', 'crm-two-factor'],
            ['POST', '/api/v1/auth/two-factor/recovery-codes', 'crm-two-factor'],
            ['DELETE', '/api/v1/auth/two-factor', 'crm-two-factor'],
            ['POST', '/api/v1/support/conversations', 'crm-support-write'],
            ['POST', '/api/v1/support/conversations/1/messages', 'crm-support-write'],
            ['PATCH', '/api/v1/support/conversations/1/status', 'crm-support-write'],
            ['GET', '/api/v1/admin-pro/mail/messages', 'crm-sensitive-mail'],
            ['POST', '/api/v1/admin-pro/mail/messages', 'crm-mail-send'],
        ];

        foreach ($expected as [$method, $path, $budget]) {
            $middleware = Route::getRoutes()->match(Request::create($path, $method))->gatherMiddleware();
            $this->assertContains('auth:sanctum', $middleware);
            $this->assertContains('throttle:'.$budget, $middleware);
        }

        $status = Route::getRoutes()->match(Request::create('/api/v1/auth/two-factor'))->gatherMiddleware();
        $this->assertNotContains('throttle:crm-two-factor', $status);

        $limiter = RateLimiter::limiter('crm-mail-send');
        $firstSender = User::factory()->create(['role' => 'editor']);
        $secondSender = User::factory()->create(['role' => 'editor']);
        $unrelatedEditor = User::factory()->create(['role' => 'editor']);
        $firstSender->adminProMailAccess()->create();
        $secondSender->adminProMailAccess()->create();

        $requests = array_map(function (User $user): Request {
            $request = Request::create('/api/v1/admin-pro/mail/messages', 'POST');
            $request->setUserResolver(fn (): User => $user);

            return $request;
        }, [$firstSender, $secondSender, $unrelatedEditor]);
        $first = $limiter($requests[0]);
        $second = $limiter($requests[1]);

        $this->assertSame([5, 30, 15, 90], array_column($first, 'maxAttempts'));
        $this->assertNotSame($first[0]->key, $second[0]->key);
        $this->assertSame($first[2]->key, $second[2]->key);
        $this->assertSame([5, 30], array_column($limiter($requests[2]), 'maxAttempts'));
    }

    public function test_open_graph_images_reuse_the_cached_jpeg_and_do_not_track_visits(): void
    {
        config(['cache.stores.file' => ['driver' => 'array']]);
        Storage::fake('public');
        $photo = UploadedFile::fake()->image('first.jpg', 900, 500)->store('events', 'public');
        $event = $this->event(['image' => $photo]);
        $url = route('events.share-image', $event);

        $original = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $etag = $original->headers->get('ETag');
        $cached = Cache::store('file')->get('event-share-image:v1:'.$event->id);
        $this->assertSame($original->getContent(), $cached['jpeg']);
        $this->assertNotEmpty($etag);
        $this->get($url.'?v=1', ['If-None-Match' => $etag])->assertNotModified();
        $this->assertSame(0, SiteVisit::query()->count());

        $replacement = UploadedFile::fake()->image('second.jpg', 700, 350)->store('events', 'public');
        $event->update(['image' => $replacement]);
        $changed = $this->get($url, ['If-None-Match' => $etag])->assertOk();
        $this->assertNotSame($etag, $changed->headers->get('ETag'));

        $event->update(['status' => EventStatus::Draft]);
        $this->get($url)->assertNotFound();
        $this->get('/')->assertOk();
        $this->assertSame(1, SiteVisit::query()->count());
    }

    private function event(array $attributes = []): Event
    {
        return Event::query()->create([
            'title' => 'Тестовий захід',
            'description' => 'Опис заходу.',
            'event_date' => today()->addDay(),
            'status' => EventStatus::Published,
            ...$attributes,
        ]);
    }
}
