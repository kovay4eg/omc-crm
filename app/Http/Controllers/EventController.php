<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\HomepageSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class EventController extends Controller
{
    public function index()
    {
        $events = Event::query()
            ->withCount('registrations')
            ->publiclyAnnounced()
            ->orderBy('event_date')
            ->get()
            ->each(function (Event $event) {
                $event->available_participants = $event->max_participants === null
                    ? null
                    : max(0, $event->max_participants - $event->registrations_count);

                $event->is_full = $event->max_participants !== null
                    && $event->available_participants === 0;

                $event->registration_is_available =
                    $event->has_registration_button
                    && $event->status !== EventStatus::Cancelled
                    && ! $event->is_full;
            });

        return view('events.index', compact('events'));
    }

    public function show(Event $event): Response|RedirectResponse
    {
        abort_if($event->summary_only, 404);

        if ($event->isEligibleForPublicSummary()) {
            $summary = $event->summary()->publiclyVisible()->first();

            abort_unless($summary, 404);

            // The editor can unpublish the summary or reschedule the event.
            // Do not cache this redirect in browsers or at shared proxies.
            return redirect()
                ->route('event-summaries.show', ['eventSummary' => $summary], 301)
                ->header('Cache-Control', 'no-store');
        }

        abort_unless($event->isPubliclyAnnounced(), 404);

        $event->loadCount('registrations');

        $event->available_participants = $event->max_participants === null
            ? null
            : max(0, $event->max_participants - $event->registrations_count);

        $event->is_full = $event->max_participants !== null
            && $event->available_participants === 0;

        $event->registration_is_available =
            $event->has_registration_button
            && $event->status !== EventStatus::Cancelled
            && ! $event->is_full;

        $settings = HomepageSetting::first();
        $fallbackImage = $settings?->smm_image
            ?: $settings?->banner_image
            ?: $settings?->logo;

        return response()->view('events.show', [
            'event' => $event,
            'smmTitle' => $event->smm_title ?: $event->title,
            'smmDescription' => $event->smm_description
                ?: Str::limit(
                    preg_replace('/\s+/', ' ', trim($event->description)),
                    180,
                ),
            'smmImage' => $event->smm_image ?: $event->image ?: $fallbackImage,
        ]);
    }
}
