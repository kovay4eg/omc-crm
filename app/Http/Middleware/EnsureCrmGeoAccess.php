<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCrmGeoAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('crm_geo.enabled') || ! $this->isCrmRequest($request)) {
            return $next($request);
        }

        $country = $request->header('CF-IPCountry');

        if ($request->attributes->get(TrustCrmIngress::VERIFIED) !== true
            || ! in_array($country, config('crm_geo.allowed_countries', []), true)) {
            $message = 'Доступ до CRM недоступний із цієї мережі.';
            $headers = ['Cache-Control' => 'no-store, private'];
            if ($request->is('api/v1', 'api/v1/*')) {
                return response()->json(['code' => 'crm_geo_restricted', 'message' => $message], 403, $headers);
            }

            return response($message, 403, $headers);
        }

        return $next($request);
    }

    private function isCrmRequest(Request $request): bool
    {
        return $request->is(
            'admin', 'admin/*', 'api/v1', 'api/v1/*', 'login', 'exit-preview',
            'livewire*/update', 'livewire*/upload-file', 'livewire*/preview-file/*',
            'google/redirect', 'google/disconnect', 'google/callback', 'google/mobile/*',
            'events/*/smm-image',
        );
    }
}
