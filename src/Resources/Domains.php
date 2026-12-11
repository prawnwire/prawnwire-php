<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Internal\Api;
use Prawnwire\Internal\Wire;

/**
 * The sending domains of the organization.
 */
final class Domains
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * Each entry has `domain`, `status`, `verifiedAt` and `createdAt`.
     *
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        return $this->api->call('GET', '/domains', [], null, Wire::rows(...));
    }
}
