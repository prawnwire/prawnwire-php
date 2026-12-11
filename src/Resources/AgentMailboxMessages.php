<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * The messages of an agent mailbox.
 */
final class AgentMailboxMessages
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * Inbox and Junk, newest arrival first: `['messages' => [...], 'nextCursor' => string|null]`.
     *
     * Options: `since` (a date or text), `to`, `from`, `subject`, `limit`, `cursor`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function list(string $address, array $params = []): array
    {
        $names = ['since' => 'since', 'to' => 'to', 'from' => 'from', 'subject' => 'subject', 'limit' => 'limit', 'cursor' => 'cursor'];
        $query = Input::query(Input::check('agentMailboxes.messages.list', $params, array_keys($names)), $names);

        return $this->api->call('GET', AgentMailboxes::path($address) . '/messages', $query, null, Wire::paged('messages'));
    }

    /**
     * One message with `text`, `html`, `links` and `attachments`.
     *
     * @return array<string, mixed>
     */
    public function get(string $address, string $id): array
    {
        return $this->api->call('GET', self::path($address, $id), [], null, Wire::object(...));
    }

    /**
     * Sends from a kept mailbox, or replies in a thread. Returns `messageId`, `threadKey` and `to`.
     *
     * Options: `to`, `cc`, `bcc` (an address, a `['name' => ..., 'address' => ...]` pair, or a list of either),
     * `subject`, `text`, `html` and `replyToMessageId` (the API's reply_to: the message to answer, not a Reply-To header).
     *
     * @param array<string, mixed> $message
     * @return array<string, mixed>
     */
    public function send(string $address, array $message): array
    {
        $input = Input::check('agentMailboxes.messages.send', $message, ['to', 'cc', 'bcc', 'subject', 'text', 'html', 'replyToMessageId']);
        $body = [];
        foreach (['to', 'cc', 'bcc'] as $option) {
            if (isset($input[$option])) {
                $body[$option] = Input::agentRecipients($input[$option], $option);
            }
        }
        foreach (['subject' => 'subject', 'text' => 'text', 'html' => 'html', 'replyToMessageId' => 'reply_to'] as $option => $field) {
            if (isset($input[$option])) {
                $body[$field] = Input::string($input[$option], $option);
            }
        }

        return $this->api->call('POST', AgentMailboxes::path($address) . '/messages', [], Input::object($body), Wire::object(...));
    }

    /**
     * The bytes of an attachment, with its type and file name (null when the API sent none).
     *
     * @return array{content: string, contentType: string|null, filename: string|null}
     */
    public function downloadAttachment(string $address, string $id, string $attachmentId): array
    {
        return $this->api->download(self::path($address, $id) . '/attachments/' . Api::segment($attachmentId));
    }

    /**
     * Moves a message to `inbox`, `archive`, `trash` or `junk`. A moved message gets a new id: the result has it.
     *
     * @return array<string, mixed>
     */
    public function move(string $address, string $id, string $folder): array
    {
        return $this->api->call('POST', self::path($address, $id) . '/move', [], ['folder' => $folder], Wire::object(...));
    }

    /**
     * Adds and removes labels. Changes: `add`, `remove` (lists of labels). Returns `id` and `labels`.
     *
     * @param array<string, mixed> $changes
     * @return array<string, mixed>
     */
    public function setLabels(string $address, string $id, array $changes): array
    {
        $input = Input::check('agentMailboxes.messages.setLabels', $changes, ['add', 'remove']);
        $body = [];
        foreach ($input as $option => $labels) {
            $body[$option] = Input::strings($labels, $option);
        }

        return $this->api->call('POST', self::path($address, $id) . '/labels', [], Input::object($body), Wire::object(...));
    }

    private static function path(string $address, string $id): string
    {
        return AgentMailboxes::path($address) . '/messages/' . Api::segment($id);
    }
}
