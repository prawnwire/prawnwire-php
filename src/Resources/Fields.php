<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Internal\Api;
use Prawnwire\Internal\Wire;

/**
 * Custom contact fields.
 */
final class Fields
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * Each entry has `key`, `label` and `type`.
     *
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        return $this->api->call('GET', '/fields', [], null, Wire::rows(...));
    }
}
