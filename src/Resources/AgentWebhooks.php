<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Webhook endpoints for agent mailbox events.
 */
final class AgentWebhooks
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * Adds an endpoint. Options: `url` and `events` (required; any of "agent.message.received",
     * "agent.message.delivered", "agent.message.bounced", "agent.message.complaint"), and `description`. The result
     * has the endpoint's `secret`; it is in this answer only.
     *
     * @param array<string, mixed> $endpoint
     * @return array<string, mixed>
     */
    public function create(array $endpoint): array
    {
        $input = Input::check('agentWebhooks.create', $endpoint, ['url', 'events', 'description'], ['url', 'events']);
        $body = ['url' => Input::string($input['url'], 'url'), 'events' => Input::strings($input['events'], 'events')];
        if (isset($input['description'])) {
            $body['description'] = Input::string($input['description'], 'description');
        }

        return $this->api->call('POST', '/agent-webhooks', [], $body, Wire::object(...));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        return $this->api->call('GET', '/agent-webhooks', [], null, Wire::rows(...));
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->api->call('GET', self::path($id), [], null, Wire::object(...));
    }

    public function delete(string $id): void
    {
        $this->api->call('DELETE', self::path($id), [], null, Wire::nothing(...));
    }

    /**
     * The delivery log: `['deliveries' => [...], 'total' => int]`. Options: `limit`, `offset`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function deliveries(string $id, array $params = []): array
    {
        $names = ['limit' => 'limit', 'offset' => 'offset'];
        $query = Input::query(Input::check('agentWebhooks.deliveries', $params, array_keys($names)), $names);

        return $this->api->call('GET', self::path($id) . '/deliveries', $query, null, Wire::deliveries(...));
    }

    /**
     * Queues a `webhook.test` delivery.
     *
     * @return array<string, mixed>
     */
    public function test(string $id): array
    {
        return $this->api->call('POST', self::path($id) . '/test', [], null, Wire::object(...));
    }

    /**
     * Sends a delivery again.
     *
     * @return array<string, mixed>
     */
    public function resend(string $id, string $deliveryId): array
    {
        return $this->api->call('POST', self::path($id) . '/deliveries/' . Api::segment($deliveryId) . '/resend', [], null, Wire::object(...));
    }

    private static function path(string $id): string
    {
        return '/agent-webhooks/' . Api::segment($id);
    }
}
