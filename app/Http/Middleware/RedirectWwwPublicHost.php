<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectWwwPublicHost
{
    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (
            $request->getHost() !== 'www.omc.pl.ua'
            || ! in_array($request->method(), ['GET', 'HEAD'], true)
        ) {
            return $next($request);
        }

        // Retain the original path, encoding, and query after the fixed origin.
        $uri = $request->getRequestUri();
        if (! str_starts_with($uri, '/')) {
            $uri = '/'.$uri;
        }

        return redirect()->away('https://omc.pl.ua'.$uri, 301);
    }
}
