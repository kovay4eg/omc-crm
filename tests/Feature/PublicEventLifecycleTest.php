<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicEventLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_past_announcement_redirects_only_while_its_summary_is_public(): void
    {
        $event = $this->createEvent(EventStatus::Published, daysFromToday: -1);
        $announcementUrl = route('events.show', $event);

        $this->get($announcementUrl)->assertNotFound();

        $summary = $event->summary()->create([
            'summary' => 'Публічний підсумок заходу.',
            'status' => EventSummary::STATUS_DRAFT,
        ]);
        $summaryUrl = route('event-summaries.show', $summary);

        $this->get($announcementUrl)->assertNotFound();
        $this->get($summaryUrl)->assertNotFound();
        $this->get('/')->assertDontSee($summaryUrl);

        $summary->update([
            'status' => EventSummary::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $this->get($announcementUrl)
            ->assertMovedPermanently()
            ->assertRedirect($summaryUrl);
        $this->get($summaryUrl)
            ->assertOk()
            ->assertSeeText('Публічний підсумок заходу.');
        $this->get('/')->assertSee($summaryUrl);

        $summary->update([
            'status' => EventSummary::STATUS_DRAFT,
            'published_at' => null,
        ]);

        $this->get($announcementUrl)->assertNotFound();
        $this->get($summaryUrl)->assertNotFound();
    }

    public function test_today_and_future_events_keep_their_announcement_but_hide_their_summary(): void
    {
        foreach ([0, 1] as $daysFromToday) {
            $event = $this->createEvent(EventStatus::Rescheduled, $daysFromToday);
            $summary = $this->publishSummary($event);

            $this->get(route('events.show', $event))->assertOk();
            $this->get(route('event-summaries.show', $summary))->assertNotFound();
        }
    }

    public function test_past_cancelled_and_draft_events_never_expose_a_summary(): void
    {
        foreach ([EventStatus::Cancelled, EventStatus::Draft] as $status) {
            $event = $this->createEvent($status, daysFromToday: -1);
            $summary = $this->publishSummary($event);

            $this->get(route('events.show', $event))->assertNotFound();
            $this->get(route('event-summaries.show', $summary))->assertNotFound();
        }
    }

    private function createEvent(EventStatus $status, int $daysFromToday): Event
    {
        return Event::query()->create([
            'title' => 'Тестовий захід',
            'description' => 'Опис тестового заходу.',
            'event_date' => today()->addDays($daysFromToday)->setTime(16, 0),
            'status' => $status->value,
            'has_registration_button' => false,
            'registration_type' => 'none',
        ]);
    }

    private function publishSummary(Event $event): EventSummary
    {
        return $event->summary()->create([
            'summary' => 'Тестовий підсумок.',
            'status' => EventSummary::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
    }
}
