<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Internal\Api;
use Prawnwire\Internal\Wire;

/**
 * Contact tags.
 */
final class Tags
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * Each entry has `tag` and `count`.
     *
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        return $this->api->call('GET', '/tags', [], null, Wire::rows(...));
    }
}
