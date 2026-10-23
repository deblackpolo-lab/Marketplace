<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * No reverse proxies are trusted for direct local requests.
     *
     * Before deployment, add only verified reverse-proxy IPs or CIDRs here
     * and limit the headers below to those the proxies overwrite. Never use
     * wildcard trust or the request's REMOTE_ADDR as the allowlist.
     *
     * @var array<int, string>
     */
    protected $proxies = [];

    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO;

    /**
     * Use only this allowlist, without config or hosting-detection fallbacks.
     */
    protected function setTrustedProxyIpAddresses(Request $request)
    {
        $this->setTrustedProxyIpAddressesToSpecificIps($request, $this->proxies);
    }
}
