<?php

namespace App\Http\Middleware;

use App\Models\Event;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRegularEvent
{
    public function handle(Request $request, Closure $next): Response
    {
        $event = $request->route('event');

        abort_unless($event instanceof Event && ! $event->summary_only, 404);

        return $next($request);
    }
}
