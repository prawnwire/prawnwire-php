<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Internal\Api;
use Prawnwire\Internal\Wire;

/**
 * Mailing lists.
 */
final class Lists
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * Each entry has `id`, `name`, `doubleOptIn`, `memberCount` and `createdAt`.
     *
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        return $this->api->call('GET', '/lists', [], null, Wire::rows(...));
    }
}
