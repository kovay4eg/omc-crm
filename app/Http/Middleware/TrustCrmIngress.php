<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

class TrustCrmIngress
{
    public const VERIFIED = 'crm.ingress.verified';

    public function handle(Request $request, Closure $next): Response
    {
        $peer = $request->server('REMOTE_ADDR');
        $proxies = config('crm_geo.proxy_cidrs', []);
        $secret = config('crm_geo.edge_secret');

        if (config('crm_geo.enabled')
            && is_string($peer) && IpUtils::checkIp($peer, $proxies)
            && is_string($secret) && strlen($secret) >= 32
            && hash_equals($secret, (string) $request->header('X-OMC-Edge-Token'))) {
            $request->attributes->set(self::VERIFIED, true);
            // After Laravel's default proxy middleware, before protocol/IP-dependent app checks.
            Request::setTrustedProxies($proxies, Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        }

        return $next($request);
    }
}
