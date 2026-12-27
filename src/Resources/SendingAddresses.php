<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * The addresses a list can send from.
 */
final class SendingAddresses
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * The addresses Prawnwire sends from.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function list(): array
    {
        return $this->api->call('GET', '/sending-addresses', [], null, Wire::generic(...));
    }
}
