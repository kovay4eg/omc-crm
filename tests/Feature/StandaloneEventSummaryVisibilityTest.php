<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventSummary;
use App\Models\User;
use App\Services\GoogleCalendarService;
use App\Support\MediaUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;
use Tests\TestCase;

class StandaloneEventSummaryVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-12 15:30:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_a_published_standalone_summary_that_already_occurred_today_is_public_but_never_an_announcement(): void
    {
        Storage::fake('public');

        $cover = UploadedFile::fake()
            ->image('standalone-cover.jpg', 400, 500)
            ->store('smm/summaries', 'public');

        $event = $this->createStandaloneEvent(
            title: 'Окремий підсумок сьогодні',
            date: now()->subHour(),
        );
        $summary = $this->createSummary(
            $event,
            EventSummary::STATUS_PUBLISHED,
            cover: $cover,
        );

        $announcementUrl = route('events.show', ['event' => $event]);
        $summaryUrl = route('event-summaries.show', ['eventSummary' => $summary]);
        $coverUrl = MediaUrl::storage($summary->smm_image);

        $this->assertNotNull($coverUrl);

        $this->get($summaryUrl)
            ->assertOk()
            ->assertSeeText('Окремий підсумок сьогодні')
            ->assertSeeText('Текст окремого підсумку.')
            ->assertSee($coverUrl);

        // A standalone summary owns its cover. It never exposes an announcement
        // poster endpoint, while the managed summary asset remains retrievable.
        $this->get(route('events.image', ['event' => $event]))->assertNotFound();
        $this->get($coverUrl)->assertOk();

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Окремий підсумок сьогодні')
            ->assertSee($summaryUrl)
            ->assertSee($coverUrl)
            ->assertDontSee('href="'.$announcementUrl.'"', false);

        $sitemap = $this->get('https://omc.pl.ua/sitemap.xml')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString(
            'https://omc.pl.ua/event-summaries/'.$summary->id,
            $sitemap,
        );
        $this->assertStringNotContainsString(
            'https://omc.pl.ua/events/'.$event->id,
            $sitemap,
        );

        $this->get($announcementUrl)->assertNotFound();
        $this->get(route('events.share-image', ['event' => $event]))->assertNotFound();
    }

    public function test_a_draft_standalone_summary_stays_private_on_every_public_surface(): void
    {
        $event = $this->createStandaloneEvent(
            title: 'Приватний окремий підсумок',
            date: now()->subMinutes(30),
        );
        $summary = $this->createSummary($event, EventSummary::STATUS_DRAFT);

        $announcementUrl = route('events.show', ['event' => $event]);
        $summaryUrl = route('event-summaries.show', ['eventSummary' => $summary]);

        $this->get($summaryUrl)->assertNotFound();
        $this->get($announcementUrl)->assertNotFound();
        $this->get(route('events.share-image', ['event' => $event]))->assertNotFound();

        $this->get('/')
            ->assertOk()
            ->assertDontSeeText('Приватний окремий підсумок')
            ->assertDontSee($summaryUrl);

        $sitemap = $this->get('https://omc.pl.ua/sitemap.xml')
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString(
            'https://omc.pl.ua/event-summaries/'.$summary->id,
            $sitemap,
        );
        $this->assertStringNotContainsString(
            'https://omc.pl.ua/events/'.$event->id,
            $sitemap,
        );
    }

    public function test_a_future_standalone_record_is_neither_an_announcement_nor_a_public_summary(): void
    {
        $event = $this->createStandaloneEvent(
            title: 'Майбутній окремий підсумок',
            date: now()->addDay(),
        );
        $summary = $this->createSummary($event, EventSummary::STATUS_PUBLISHED);

        $this->get(route('events.show', ['event' => $event]))->assertNotFound();
        $this->get(route('events.share-image', ['event' => $event]))->assertNotFound();
        $this->get(route('event-summaries.show', ['eventSummary' => $summary]))->assertNotFound();

        $home = $this->get('/')->assertOk();
        $home->assertDontSeeText('Майбутній окремий підсумок');

        $sitemap = $this->get('https://omc.pl.ua/sitemap.xml')
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString(
            'https://omc.pl.ua/events/'.$event->id,
            $sitemap,
        );
        $this->assertStringNotContainsString(
            'https://omc.pl.ua/event-summaries/'.$summary->id,
            $sitemap,
        );
    }

    public function test_standalone_summary_records_never_sync_to_google_calendar(): void
    {
        $this->mock(GoogleCalendarService::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('createEvent');
            $mock->shouldNotReceive('updateEvent');
            $mock->shouldNotReceive('deleteEvent');
        });

        $user = User::factory()->create(['role' => 'editor']);
        $event = $this->createStandaloneEvent(
            title: 'Підсумок без календаря',
            date: now()->subHour(),
            user: $user,
        );

        $event->update(['title' => 'Оновлений підсумок без календаря']);
        $event->delete();
    }

    public function test_public_and_crm_registration_are_blocked_without_sending_mail(): void
    {
        Mail::fake();

        $event = $this->createStandaloneEvent('Захід без форми реєстрації', now()->subHour());
        $event->update([
            'has_registration_button' => true,
            'registration_type' => 'internal',
            'notify_email' => 'notifications@example.test',
        ]);
        $user = User::factory()->create(['role' => 'editor']);
        $headers = ['Authorization' => 'Bearer '.$user->createToken('Registration test')->plainTextToken];
        $participant = ['name' => 'Тестовий учасник', 'email' => 'participant@example.test', 'phone' => '+380500000000'];

        $this->postJson('/api/register', ['event_id' => $event->id, ...$participant])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('event_id');
        $this->postJson('/api/v1/events/'.$event->id.'/registrations', $participant, $headers)->assertNotFound();

        $this->assertDatabaseCount('registrations', 0);
        Mail::assertNothingSent();
    }

    public function test_mobile_event_surfaces_hide_standalone_records_while_the_summary_api_and_count_keep_them(): void
    {
        Storage::fake('public');

        $cover = UploadedFile::fake()
            ->image('mobile-summary-cover.jpg', 400, 500)
            ->store('smm/summaries', 'public');
        $event = $this->createStandaloneEvent(
            title: 'Підсумок лише у розділі підсумків',
            date: now()->subHour(),
        );
        $summary = $this->createSummary(
            $event,
            EventSummary::STATUS_PUBLISHED,
            cover: $cover,
        );
        $user = User::factory()->create(['role' => 'admin']);
        $headers = [
            'Authorization' => 'Bearer '.$user->createToken('Standalone summary test')->plainTextToken,
        ];

        $this->getJson('/api/v1/events', $headers)
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/events/'.$event->id, $headers)->assertNotFound();

        $this->getJson('/api/v1/event-summaries', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.event.id', $event->id)
            ->assertJsonPath('data.0.event.title', 'Підсумок лише у розділі підсумків')
            ->assertJsonPath('data.0.event.image_url', null)
            ->assertJsonPath('data.0.summary.id', $summary->id)
            ->assertJsonPath('data.0.summary.smm.image_url', MediaUrl::storage($summary->smm_image));

        $this->getJson('/api/v1/dashboard', $headers)
            ->assertOk()
            ->assertJsonPath('data.stats.events_total', 0)
            ->assertJsonPath('data.stats.active_events', 0)
            ->assertJsonPath('data.stats.published_summaries', 1)
            ->assertJsonCount(0, 'data.upcoming_events');

        $this->postJson('/api/v1/events/'.$event->id.'/summary', [
            'summary' => 'Оновлений текст підсумку.',
            'status' => EventSummary::STATUS_DRAFT,
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.summary.status', EventSummary::STATUS_DRAFT);

        $this->get(route('event-summaries.show', $summary))->assertNotFound();
    }

    private function createStandaloneEvent(
        string $title,
        Carbon $date,
        ?User $user = null,
    ): Event {
        return Event::query()->create([
            'title' => $title,
            'description' => 'Опис окремого підсумку.',
            'event_date' => $date,
            'image' => null,
            'status' => EventStatus::Published->value,
            'summary_only' => true,
            'has_registration_button' => false,
            'registration_type' => 'none',
            'show_available_slots' => false,
            'user_id' => $user?->id,
        ]);
    }

    private function createSummary(Event $event, string $status, ?string $cover = null): EventSummary
    {
        return $event->summary()->create([
            'summary' => 'Текст окремого підсумку.',
            'status' => $status,
            'published_at' => $status === EventSummary::STATUS_PUBLISHED ? now() : null,
            'smm_image' => $cover,
        ])->refresh();
    }
}
