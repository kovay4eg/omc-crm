<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventSummary;
use App\Models\SiteSetting;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_includes_only_canonical_public_pages_and_events(): void
    {
        $upcoming = $this->createEvent(now()->addDay());
        $today = $this->createEvent(now(), EventStatus::Rescheduled);
        $upcomingDraft = $this->createEvent(now()->addDay(), EventStatus::Draft);
        $past = $this->createEvent(now()->subDay());
        $pastWithoutSummary = $this->createEvent(now()->subDays(2));
        $pastWithDraftSummary = $this->createEvent(now()->subDays(2));
        $pastCancelled = $this->createEvent(now()->subDays(2), EventStatus::Cancelled);

        $publishedSummary = $this->createSummary($past);
        $this->createSummary($pastWithDraftSummary, EventSummary::STATUS_DRAFT);
        $this->createSummary($pastCancelled);
        $this->createSummary($upcoming);

        $response = $this->get('https://omc.pl.ua/sitemap.xml?source=test')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $this->assertSame('urlset', $xml->getName());
        $this->assertSame('http://www.sitemaps.org/schemas/sitemap/0.9', $xml->getDocNamespaces()['']);

        $urls = [];
        foreach ($xml->url as $item) {
            $urls[] = (string) $item->loc;
        }

        $this->assertEqualsCanonicalizing([
            'https://omc.pl.ua/',
            'https://omc.pl.ua/app',
            'https://omc.pl.ua/privacy-policy',
            'https://omc.pl.ua/support/omc-crm',
            'https://omc.pl.ua/account-deletion',
            'https://omc.pl.ua/reporting',
            'https://omc.pl.ua/calendar-plan',
            'https://omc.pl.ua/events/'.$upcoming->id,
            'https://omc.pl.ua/events/'.$today->id,
            'https://omc.pl.ua/event-summaries/'.$publishedSummary->id,
        ], $urls);

        foreach ([$upcomingDraft, $past, $pastWithoutSummary, $pastWithDraftSummary, $pastCancelled] as $event) {
            $this->assertNotContains('https://omc.pl.ua/events/'.$event->id, $urls);
        }
    }

    public function test_robots_file_points_to_the_canonical_sitemap(): void
    {
        $this->assertMatchesRegularExpression(
            '/^Sitemap: https:\/\/omc\.pl\.ua\/sitemap\.xml\s*$/m',
            file_get_contents(public_path('robots.txt')),
        );
    }

    public function test_the_sitemap_is_temporarily_unavailable_during_site_maintenance(): void
    {
        SiteSetting::query()->create(['maintenance_mode' => true]);

        $this->get('https://omc.pl.ua/sitemap.xml')->assertServiceUnavailable();
    }

    private function createEvent(CarbonInterface $date, EventStatus $status = EventStatus::Published): Event
    {
        return Event::query()->create([
            'title' => 'Тестовий захід',
            'description' => 'Тестовий опис заходу.',
            'event_date' => $date,
            'status' => $status,
            'has_registration_button' => false,
            'registration_type' => 'none',
        ]);
    }

    private function createSummary(Event $event, string $status = EventSummary::STATUS_PUBLISHED): EventSummary
    {
        return $event->summary()->create([
            'summary' => 'Тестовий підсумок.',
            'status' => $status,
            'published_at' => $status === EventSummary::STATUS_PUBLISHED ? now() : null,
        ]);
    }
}
