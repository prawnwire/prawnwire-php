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

    private const TEMPLATE = [
        'from', 'to', 'cc', 'bcc', 'replyTo', 'templateId', 'templateAlias', 'templateModel', 'headers', 'tag', 'metadata',
        'attachments', 'messageStream', 'inlineCss', 'addToContacts',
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
     * Sends one message with a template. Give `templateId` or `templateAlias`, and the values the template writes in
     * `templateModel` (its keys are yours and are never renamed).
     *
     * Options: `from`, `to`, `cc`, `bcc`, `replyTo`, `headers`, `tag`, `metadata`, `attachments` and `messageStream` as in
     * {@see Emails::send()}, plus `templateId`, `templateAlias`, `templateModel`, `inlineCss` and `addToContacts`. A value the
     * template writes outside any section is required: a model without it is refused with code 1120.
     *
     * @param array<string, mixed> $message
     * @return array<string, mixed>
     */
    public function sendWithTemplate(array $message): array
    {
        return $this->api->call('POST', '/email/withTemplate', [], self::templateWire($message, 'emails.sendWithTemplate'), Wire::object(...));
    }

    /**
     * Sends up to 500 template messages in one request. Returns one entry per message, in order, like {@see Emails::sendBatch()}.
     *
     * @param list<array<string, mixed>> $messages
     * @return list<array<string, mixed>>
     */
    public function sendBatchWithTemplates(array $messages): array
    {
        $body = [];
        foreach ($messages as $message) {
            $body[] = self::templateWire($message, 'emails.sendBatchWithTemplates');
        }

        return $this->api->call('POST', '/email/batchWithTemplates', [], ['Messages' => $body], Wire::batch(...));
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
        $wire = self::recipients($input);
        foreach (['subject' => 'Subject', 'html' => 'HtmlBody', 'text' => 'TextBody', 'tag' => 'Tag', 'messageStream' => 'MessageStream'] as $option => $field) {
            if (isset($input[$option])) {
                $wire[$field] = Input::string($input[$option], $option);
            }
        }
        self::addMetadata($wire, $input);
        if (isset($input['trackOpens'])) {
            $wire['TrackOpens'] = Input::bool($input['trackOpens'], 'trackOpens');
        }
        self::addHeadersAndAttachments($wire, $input, $operation);

        return $wire;
    }

    /**
     * One template message as the API wants it.
     *
     * @param array<mixed> $message
     * @return array<string, mixed>
     */
    public static function templateWire(array $message, string $operation): array
    {
        $input = Input::check($operation, $message, self::TEMPLATE, ['from', 'to', 'templateModel']);
        $wire = self::recipients($input);
        $wire['TemplateModel'] = Input::object(Input::map($input['templateModel'], 'templateModel'));
        if (isset($input['templateId'])) {
            if (!is_int($input['templateId'])) {
                throw new InvalidArgumentException('templateId must be an integer.');
            }
            $wire['TemplateId'] = $input['templateId'];
        }
        foreach (['templateAlias' => 'TemplateAlias', 'tag' => 'Tag', 'messageStream' => 'MessageStream'] as $option => $field) {
            if (isset($input[$option])) {
                $wire[$field] = Input::string($input[$option], $option);
            }
        }
        foreach (['inlineCss' => 'InlineCss', 'addToContacts' => 'AddToContacts'] as $option => $field) {
            if (isset($input[$option])) {
                $wire[$field] = Input::bool($input[$option], $option);
            }
        }
        self::addMetadata($wire, $input);
        self::addHeadersAndAttachments($wire, $input, $operation);

        return $wire;
    }

    /**
     * The sender and the recipients, which every message has.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private static function recipients(array $input): array
    {
        $wire = ['From' => Input::string($input['from'], 'from'), 'To' => Input::joined($input['to'], 'to')];
        foreach (['cc' => 'Cc', 'bcc' => 'Bcc', 'replyTo' => 'ReplyTo'] as $option => $field) {
            if (isset($input[$option])) {
                $wire[$field] = Input::joined($input[$option], $option);
            }
        }

        return $wire;
    }

    /**
     * @param array<string, mixed> $wire
     * @param array<string, mixed> $input
     */
    private static function addMetadata(array &$wire, array $input): void
    {
        if (isset($input['metadata'])) {
            $wire['Metadata'] = Input::object(Input::map($input['metadata'], 'metadata'));
        }
    }

    /**
     * @param array<string, mixed> $wire
     * @param array<string, mixed> $input
     */
    private static function addHeadersAndAttachments(array &$wire, array $input, string $operation): void
    {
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
