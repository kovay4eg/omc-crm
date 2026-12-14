<?php

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ScrollHeadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_headings_share_one_deferred_script_and_have_separate_regions(): void
    {
        $this->assertHeadings($this->get('/')->assertOk(), [
            'bgText',
            'bgTextSecondary',
            'heroBg',
            'statutBgText',
            'calendarBg',
            'reportsBg',
            'bgWatermark',
            'eventsWatermarkTrack',
            'eventSummariesWatermarkTrack',
            'contactsWatermarkTrack',
        ]);
    }

    public function test_documents_use_shared_motion_when_opened_directly(): void
    {
        $this->assertHeadings($this->get(route('calendar-plan'))->assertOk(), ['calendarBg']);
        $this->assertHeadings($this->get(route('reporting'))->assertOk(), ['reportsBg']);
    }

    private function assertHeadings(TestResponse $response, array $ids): void
    {
        $html = new DOMDocument;
        $html->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($html);

        $this->assertCount(1, $xpath->query('//script[contains(@src, "js/scroll-headings.js?v=") and @defer]'));
        foreach ($ids as $id) {
            $this->assertCount(1, $xpath->query("//*[@id='{$id}' and @data-scroll-heading and ancestor::*[@data-scroll-heading-region]]"), $id);
        }
    }
}
