<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use InvalidArgumentException;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Sending and reading email.
 */
final class Emails
{
    private const MESSAGE = [
        'from', 'to', 'cc', 'bcc', 'replyTo', 'subject', 'html', 'text', 'headers', 'tag', 'metadata', 'attachments',
        'trackOpens', 'messageStream',
    ];

    public function __construct(private readonly Api $api)
    {
    }

    /**
     * Sends one message. A message needs `from`, at least one `to`, and `text`, `html` or both.
     *
     * Options: `from`, `to`, `cc`, `bcc`, `replyTo` (each an address or a list of addresses), `subject`, `html`,
     * `text`, `headers` (a map of name to value, or a list of `['name' => ..., 'value' => ...]`), `tag`, `metadata`
     * (a map of strings), `attachments` (a list of `['filename', 'content' (base64 text) or 'data' (raw bytes),
     * 'contentType', 'contentId']`), `trackOpens` and `messageStream` ("outbound" or "broadcast").
     *
     * Returns `to`, `submittedAt`, `messageId`, `errorCode` and `message`; a broadcast also has `messageStream` and
     * `recipientResults`.
     *
     * @param array<string, mixed> $message
     * @return array<string, mixed>
     */
    public function send(array $message): array
    {
        return $this->api->call('POST', '/email', [], self::wire($message, 'emails.send'), Wire::object(...));
    }

    /**
     * Sends up to 500 messages in one request. Returns one entry per message, in order, each with `ok`: a message the
     * API refuses does not throw.
     *
     * @param list<array<string, mixed>> $messages
     * @return list<array<string, mixed>>
     */
    public function sendBatch(array $messages): array
    {
        $body = [];
        foreach ($messages as $message) {
            $body[] = self::wire($message, 'emails.sendBatch');
        }

        return $this->api->call('POST', '/email/batch', [], $body, Wire::batch(...));
    }

    /**
     * A page of sent and queued messages: `totalCount` and `messages`.
     *
     * Options: `count`, `offset`, `status`, `recipient`, `fromEmail`, `tag`, `subject`, `fromDate`, `toDate`,
     * `messageStream`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        $names = [
            'count' => 'count', 'offset' => 'offset', 'status' => 'status', 'recipient' => 'recipient',
            'fromEmail' => 'fromemail', 'tag' => 'tag', 'subject' => 'subject', 'fromDate' => 'fromdate',
            'toDate' => 'todate', 'messageStream' => 'messagestream',
        ];
        $query = Input::query(Input::check('emails.list', $params, array_keys($names)), $names);

        return $this->api->call('GET', '/messages/outbound', $query, null, Wire::object(...));
    }

    /**
     * One message with its bodies and its delivery `events`.
     *
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->api->call('GET', '/messages/outbound/' . Api::segment($id) . '/details', [], null, Wire::emailDetails(...));
    }

    /**
     * One message as the API wants it.
     *
     * @param array<mixed> $message
     * @return array<string, mixed>
     */
    public static function wire(array $message, string $operation): array
    {
        $input = Input::check($operation, $message, self::MESSAGE, ['from', 'to']);
        $wire = ['From' => Input::string($input['from'], 'from'), 'To' => Input::joined($input['to'], 'to')];
        foreach (['cc' => 'Cc', 'bcc' => 'Bcc', 'replyTo' => 'ReplyTo'] as $option => $field) {
            if (isset($input[$option])) {
                $wire[$field] = Input::joined($input[$option], $option);
            }
        }
        foreach (['subject' => 'Subject', 'html' => 'HtmlBody', 'text' => 'TextBody', 'tag' => 'Tag', 'messageStream' => 'MessageStream'] as $option => $field) {
            if (isset($input[$option])) {
                $wire[$field] = Input::string($input[$option], $option);
            }
        }
        if (isset($input['metadata'])) {
            $wire['Metadata'] = Input::object(Input::map($input['metadata'], 'metadata'));
        }
        if (isset($input['trackOpens'])) {
            $wire['TrackOpens'] = Input::bool($input['trackOpens'], 'trackOpens');
        }
        if (isset($input['headers'])) {
            $wire['Headers'] = self::headers(Input::map($input['headers'], 'headers'));
        }
        if (isset($input['attachments'])) {
            $attachments = [];
            foreach (Input::map($input['attachments'], 'attachments') as $attachment) {
                $attachments[] = self::attachment($attachment, $operation);
            }
            $wire['Attachments'] = $attachments;
        }

        return $wire;
    }

    /**
     * @param array<mixed> $headers a map of name to value, or a list of `['name' => ..., 'value' => ...]`
     * @return list<array{Name: string, Value: string}>
     */
    private static function headers(array $headers): array
    {
        $wire = [];
        if (!array_is_list($headers)) {
            foreach ($headers as $name => $value) {
                $wire[] = ['Name' => (string) $name, 'Value' => Input::string($value, 'headers')];
            }

            return $wire;
        }
        foreach ($headers as $header) {
            if (!is_array($header)) {
                throw new InvalidArgumentException('headers must be a map of name to value, or a list of name and value pairs.');
            }
            $name = $header['name'] ?? $header[0] ?? null;
            $value = $header['value'] ?? $header[1] ?? null;
            $wire[] = ['Name' => Input::string($name, 'headers name'), 'Value' => Input::string($value, 'headers value')];
        }

        return $wire;
    }

    /**
     * @return array<string, string>
     */
    private static function attachment(mixed $attachment, string $operation): array
    {
        $input = Input::check($operation . ' attachment', Input::map($attachment, 'an attachment'), ['filename', 'content', 'data', 'contentType', 'contentId'], ['filename']);
        if (isset($input['content']) === isset($input['data'])) {
            throw new InvalidArgumentException(sprintf('%s: an attachment needs "content" (base64 text) or "data" (raw bytes), not both and not neither.', $operation));
        }
        $wire = [
            'Name' => Input::string($input['filename'], 'filename'),
            'Content' => isset($input['data'])
                ? base64_encode(Input::string($input['data'], 'data'))
                : Input::string($input['content'] ?? null, 'content'),
        ];
        if (isset($input['contentType'])) {
            $wire['ContentType'] = Input::string($input['contentType'], 'contentType');
        }
        if (isset($input['contentId'])) {
            $wire['ContentID'] = Input::string($input['contentId'], 'contentId');
        }

        return $wire;
    }
}
