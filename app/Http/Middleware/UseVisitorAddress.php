<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Visitors come through Cloudflare, so the connection is Cloudflare's and the
 * visitor's own address is in a header. Anyone can write that header, so it is
 * only believed on connections that really are from Cloudflare.
 *
 * The web server (TRUSTED_PROXY=local) has already looked past Coolify's proxy.
 */
class UseVisitorAddress
{
    /** https://www.cloudflare.com/ips/ */
    private const CLOUDFLARE = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
        '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
        '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
        '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $visitor = $request->headers->get('CF-Connecting-IP');

        if (filter_var($visitor, FILTER_VALIDATE_IP) && IpUtils::checkIp((string) $request->server('REMOTE_ADDR'), self::CLOUDFLARE)) {
            $request->server->set('REMOTE_ADDR', $visitor);
        }

        return $next($request);
    }
}
