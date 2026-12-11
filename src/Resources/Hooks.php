<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Webhooks for newsletter contact events.
 */
final class Hooks
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * Subscribes a URL to one event. Options: `event` and `targetUrl`, both required. The result has `id`, `event`,
     * `targetUrl`, `createdAt` and `secret`; the secret is in this answer only.
     *
     * @param array<string, mixed> $hook
     * @return array<string, mixed>
     */
    public function create(array $hook): array
    {
        $input = Input::check('hooks.create', $hook, ['event', 'targetUrl'], ['event', 'targetUrl']);
        $body = ['event' => Input::string($input['event'], 'event'), 'target_url' => Input::string($input['targetUrl'], 'targetUrl')];

        return $this->api->call('POST', '/hooks', [], $body, Wire::row(...));
    }

    public function delete(string $hookId): void
    {
        $this->api->call('DELETE', '/hooks/' . Api::segment($hookId), [], null, Wire::nothing(...));
    }
}
