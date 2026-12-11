<?php

declare(strict_types=1);

namespace Prawnwire\Http;

use Prawnwire\Exceptions\PrawnwireException;

/**
 * Sends one HTTP request. The client ships {@see CurlTransport}; pass your own to the client to route requests
 * elsewhere (a test double, a proxy, an instrumented client).
 *
 * An implementation returns the answer whatever its status, and throws a {@see PrawnwireException} with status 0 and
 * code "timeout" or "network_error" when no answer arrived. It must not follow redirects, retry, or sleep.
 */
interface Transport
{
    /**
     * @throws PrawnwireException
     */
    public function send(Request $request): Response;
}
