<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventSummary;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    private const CANONICAL_ORIGIN = 'https://omc.pl.ua';

    public function __invoke(): Response
    {
        $paths = collect([
            '/',
            route('app.download', [], false),
            route('privacy-policy', [], false),
            route('omc-crm.support', [], false),
            route('account-deletion', [], false),
            route('reporting', [], false),
            route('calendar-plan', [], false),
        ])
            ->concat(Event::query()->publiclyAnnounced()->orderBy('id')->pluck('id')
                ->map(fn ($id) => route('events.show', ['event' => $id], false)))
            ->concat(EventSummary::query()->publiclyVisible()->orderBy('id')->pluck('id')
                ->map(fn ($id) => route('event-summaries.show', ['eventSummary' => $id], false)));

        $urls = $paths->map(fn (string $path) => self::CANONICAL_ORIGIN.$path);

        return response()->view('sitemap', compact('urls'), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
