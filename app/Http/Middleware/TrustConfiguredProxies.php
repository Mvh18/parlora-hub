<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;

/**
 * Trusts only the proxies listed in HUB_TRUSTED_PROXIES, and none by default.
 *
 * An entry is an IP address, a CIDR range or a host name. A host name lets the
 * Compose proxy be trusted by its service name: its address changes, and
 * trusting the whole Docker network would also trust every client of the app
 * port, which reaches the container through the network's gateway.
 */
class TrustConfiguredProxies extends TrustProxies
{
    /**
     * The client address and the scheme are all Hub needs; the proxy passes
     * the original Host header through.
     *
     * @var int
     */
    protected $headers = Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO;

    /**
     * @return list<string>
     */
    protected function proxies(): array
    {
        /** @var list<string> $entries */
        $entries = config('hub.trusted_proxies');

        $addresses = [];

        foreach ($entries as $entry) {
            $isAddress = filter_var(explode('/', $entry, 2)[0], FILTER_VALIDATE_IP) !== false;

            // An unknown name (the proxy is not running) trusts nobody.
            array_push($addresses, ...($isAddress ? [$entry] : (gethostbynamel($entry) ?: [])));
        }

        return $addresses;
    }
}
