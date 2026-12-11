<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Internal\Api;
use Prawnwire\Internal\Wire;

/**
 * The public plans and prices.
 */
final class Plans
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * The catalog: `plans`, `newsletterTiers` and `newsletterLargerVolumes`.
     *
     * @return array<string, mixed>
     */
    public function list(): array
    {
        return $this->api->call('GET', '/plans', [], null, Wire::plans(...));
    }
}
