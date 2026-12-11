<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Mailboxes of their own for AI agents and test runners, on your verified domains.
 */
final class AgentMailboxes
{
    /** The messages of a mailbox. */
    public readonly AgentMailboxMessages $messages;

    /** The conversations of a mailbox. */
    public readonly AgentMailboxThreads $threads;

    public function __construct(private readonly Api $api)
    {
        $this->messages = new AgentMailboxMessages($api);
        $this->threads = new AgentMailboxThreads($api);
    }

    /**
     * Creates a kept or throwaway mailbox. Answers when the mailbox is ready or still being created (`status`).
     *
     * Options: `localPart`, `domain`, `name`, `kind` ("kept" or "throwaway"; all four required), `expiresIn`
     * (seconds, throwaway only) and `mailboxKey` (`['access', 'days', 'name']`; pass `[]` for the defaults). The result
     * has a `mailboxKey` entry only when you asked for a key: the key, or null when it could not be made.
     *
     * @param array<string, mixed> $mailbox
     * @return array<string, mixed>
     */
    public function create(array $mailbox): array
    {
        $input = Input::check(
            'agentMailboxes.create',
            $mailbox,
            ['localPart', 'domain', 'name', 'kind', 'expiresIn', 'mailboxKey'],
            ['localPart', 'domain', 'name', 'kind'],
        );
        $body = Input::pick($input, ['localPart' => 'local_part', 'domain' => 'domain', 'name' => 'name', 'kind' => 'kind', 'expiresIn' => 'expires_in']);
        if (isset($input['mailboxKey'])) {
            $key = Input::check('agentMailboxes.create mailboxKey', Input::map($input['mailboxKey'], 'mailboxKey'), ['access', 'days', 'name']);
            $body['mailbox_key'] = Input::object($key);
        }

        return $this->api->call('POST', '/agent-mailboxes', [], $body, Wire::object(...));
    }

    /**
     * `['mailboxes' => [...], 'nextCursor' => string|null]`. Options: `limit`, `cursor`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        $names = ['limit' => 'limit', 'cursor' => 'cursor'];
        $query = Input::query(Input::check('agentMailboxes.list', $params, array_keys($names)), $names);

        return $this->api->call('GET', '/agent-mailboxes', $query, null, Wire::paged('mailboxes'));
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $address): array
    {
        return $this->api->call('GET', self::path($address), [], null, Wire::object(...));
    }

    /**
     * Renames a mailbox or changes when a throwaway one expires. Changes: `name`, `expiresIn`.
     *
     * @param array<string, mixed> $changes
     * @return array<string, mixed>
     */
    public function update(string $address, array $changes): array
    {
        $input = Input::check('agentMailboxes.update', $changes, ['name', 'expiresIn']);

        return $this->api->call('PATCH', self::path($address), [], Input::object(Input::pick($input, ['name' => 'name', 'expiresIn' => 'expires_in'])), Wire::object(...));
    }

    /**
     * Queues the deletion of a mailbox.
     *
     * @return array<string, mixed>
     */
    public function delete(string $address): array
    {
        return $this->api->call('DELETE', self::path($address), [], null, Wire::object(...));
    }

    /**
     * Makes a `pwmk_` key for hosted MCP and the `prawnwire` command. Options: `access`, `days`, `name`. The answer
     * has `id`, `key`, `access` and `expiresAt`; the key is in this answer only.
     *
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function createKey(string $address, array $options = []): array
    {
        $input = Input::check('agentMailboxes.createKey', $options, ['access', 'days', 'name']);

        // The API refuses a request without a body, so this always sends one.
        return $this->api->call('POST', self::path($address) . '/keys', [], Input::object($input), Wire::object(...));
    }

    /**
     * The send caps, the pause switch and the allow and block lists.
     *
     * @return array<string, mixed>
     */
    public function getPolicy(string $address): array
    {
        return $this->api->call('GET', self::path($address) . '/policy', [], null, Wire::object(...));
    }

    /**
     * Changes: `sendDailyCap`, `threadReplyCap`, `replyToAutomated`, `paused`.
     *
     * @param array<string, mixed> $changes
     * @return array<string, mixed>
     */
    public function updatePolicy(string $address, array $changes): array
    {
        $names = ['sendDailyCap' => 'send_daily_cap', 'threadReplyCap' => 'thread_reply_cap', 'replyToAutomated' => 'reply_to_automated', 'paused' => 'paused'];
        $input = Input::check('agentMailboxes.updatePolicy', $changes, array_keys($names));

        return $this->api->call('PATCH', self::path($address) . '/policy', [], Input::object(Input::pick($input, $names)), Wire::object(...));
    }

    /**
     * Replaces the allow and block lists of the sides you pass: `['inbound' => ['allow' => [...], 'block' => [...]],
     * 'outbound' => [...]]`.
     *
     * @param array<string, mixed> $rules
     * @return array<string, mixed>
     */
    public function replaceRules(string $address, array $rules): array
    {
        $input = Input::check('agentMailboxes.replaceRules', $rules, ['inbound', 'outbound']);
        $body = [];
        foreach ($input as $side => $lists) {
            $body[$side] = Input::object(Input::check('agentMailboxes.replaceRules ' . $side, Input::map($lists, $side), ['allow', 'block']));
        }

        return $this->api->call('PUT', self::path($address) . '/rules', [], Input::object($body), Wire::object(...));
    }

    public static function path(string $address): string
    {
        return '/agent-mailboxes/' . Api::segment($address);
    }
}
