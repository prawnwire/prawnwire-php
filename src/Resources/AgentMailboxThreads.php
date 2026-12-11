<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * The conversations of an agent mailbox.
 */
final class AgentMailboxThreads
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * `['threads' => [...], 'nextCursor' => string|null]`. Options: `limit`, `cursor`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function list(string $address, array $params = []): array
    {
        $names = ['limit' => 'limit', 'cursor' => 'cursor'];
        $query = Input::query(Input::check('agentMailboxes.threads.list', $params, array_keys($names)), $names);

        return $this->api->call('GET', AgentMailboxes::path($address) . '/threads', $query, null, Wire::paged('threads'));
    }

    /**
     * One thread with its `messages`.
     *
     * @return array<string, mixed>
     */
    public function get(string $address, string $threadId): array
    {
        return $this->api->call('GET', AgentMailboxes::path($address) . '/threads/' . Api::segment($threadId), [], null, Wire::object(...));
    }
}
