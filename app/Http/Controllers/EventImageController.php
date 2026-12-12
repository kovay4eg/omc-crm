<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventSummary;
use App\Support\MediaStorage;

class EventImageController extends Controller
{
    public function show(Event $event)
    {
        abort_if($event->summary_only, 404);

        $hasPublishedSummary = $event->summary()
            ->where('status', EventSummary::STATUS_PUBLISHED)
            ->exists();

        abort_unless(
            ($event->isPubliclyAnnounced() || $hasPublishedSummary || auth()->check())
                && filled($event->image),
            404,
        );

        return MediaStorage::response($event->image);
    }

    /**
     * Віддає окрему SMM-обкладинку для повторного відкриття у Filament.
     * Це не залежить від символічного посилання public/storage.
     */
    public function showSmmImage(Event $event)
    {
        abort_unless(! $event->summary_only && auth()->check() && filled($event->smm_image), 404);

        return MediaStorage::response($event->smm_image);
    }
}
