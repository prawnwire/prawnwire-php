<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Internal\Api;
use Prawnwire\Internal\Wire;

/**
 * The members of the organization.
 */
final class Members
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * Each entry has `email`, `name`, `role` and `joinedAt`.
     *
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        return $this->api->call('GET', '/members', [], null, Wire::rows(...));
    }
}
