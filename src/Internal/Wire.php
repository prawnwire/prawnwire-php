<?php

declare(strict_types=1);

namespace Prawnwire\Internal;

use UnexpectedValueException;

/**
 * How an answer of the API becomes a result: camelCase keys, with the caller's own data left alone. Pure functions.
 *
 * A shape function takes the decoded JSON and returns the result. It throws an UnexpectedValueException when the
 * JSON does not have the shape the API documents; the client turns that into an `invalid_response` error.
 */
final class Wire
{
    /** Keys whose value is the caller's own data: their keys are never renamed. */
    private const USER_DATA = [
        'Metadata', 'metadata', 'fields', 'properties', 'TemplateModel', 'TestRenderModel', 'SuggestedTemplateModel', 'blocks',
        'trigger', 'config', 'scope', 'criteria', 'rule', 'style', 'list_blocks', 'all_blocks', 'goal', 'lanes', 'steps',
        'lists', 'event', 'email',
    ];

    private function __construct()
    {
    }

    /** `MessageID` becomes `messageId`, `next_cursor` becomes `nextCursor`, `HtmlBody` becomes `htmlBody`. */
    public static function key(string $key): string
    {
        if (strlen($key) > 2 && str_ends_with($key, 'ID')) {
            $key = substr($key, 0, -2) . 'Id';
        }
        if (str_contains($key, '_')) {
            $parts = explode('_', $key);
            $key = array_shift($parts) . implode('', array_map(ucfirst(...), $parts));
        }

        return lcfirst($key);
    }

    /** Renames every key of a decoded answer, leaving metadata and contact fields alone. */
    public static function convert(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        $converted = [];
        foreach ($value as $name => $item) {
            if (is_int($name)) {
                $converted[$name] = self::convert($item);
            } else {
                $converted[self::key($name)] = in_array($name, self::USER_DATA, true) ? $item : self::convert($item);
            }
        }

        return $converted;
    }

    /**
     * @return array<string, mixed>
     */
    public static function map(mixed $value): array
    {
        if (!is_array($value)) {
            throw new UnexpectedValueException('Expected a JSON object.');
        }
        /** @var array<string, mixed> $value */
        return $value;
    }

    public static function need(mixed $wire, string $key): mixed
    {
        $map = self::map($wire);
        if (!array_key_exists($key, $map)) {
            throw new UnexpectedValueException(sprintf('The answer has no "%s".', $key));
        }

        return $map[$key];
    }

    /**
     * The whole answer.
     *
     * @return array<string, mixed>
     */
    public static function object(mixed $wire): array
    {
        return self::map(self::convert($wire));
    }

    /**
     * The answer of the Templates and Newsletters operations: renamed, and a body with `data` and nothing else is that
     * `data`.
     *
     * @return array<mixed>
     */
    public static function generic(mixed $wire): array
    {
        if (is_array($wire) && array_keys($wire) === ['data']) {
            $wire = $wire['data'];
        }
        $converted = self::convert($wire);
        if (!is_array($converted)) {
            throw new UnexpectedValueException('Expected a JSON object or array.');
        }

        return $converted;
    }

    /**
     * The `data` member of the answer, an object.
     *
     * @return array<string, mixed>
     */
    public static function row(mixed $wire): array
    {
        return self::object(self::need($wire, 'data'));
    }

    /**
     * The `data` member of the answer, a list of objects.
     *
     * @return list<array<string, mixed>>
     */
    public static function rows(mixed $wire): array
    {
        return self::objects(self::need($wire, 'data'));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function objects(mixed $items): array
    {
        if (!is_array($items)) {
            throw new UnexpectedValueException('Expected a JSON array.');
        }
        $objects = [];
        foreach ($items as $item) {
            $objects[] = self::object($item);
        }

        return $objects;
    }

    /**
     * `{"data": [...], "next_cursor": ...}` becomes `{<items>: [...], "nextCursor": ...}`.
     *
     * @return \Closure(mixed): array<string, mixed>
     */
    public static function paged(string $items): \Closure
    {
        return static fn (mixed $wire): array => [
            $items => self::rows($wire),
            'nextCursor' => self::map($wire)['next_cursor'] ?? null,
        ];
    }

    /**
     * The answer of a send of many: each entry carries `ok`, true when the API took the message.
     *
     * @return list<array<string, mixed>>
     */
    public static function batch(mixed $wire): array
    {
        $entries = [];
        foreach (self::objectsRaw($wire) as $original) {
            $entry = self::object($original);
            $entry['ok'] = ($original['ErrorCode'] ?? null) === 0;
            $entries[] = $entry;
        }

        return $entries;
    }

    /**
     * @return array<string, mixed>
     */
    public static function emailDetails(mixed $wire): array
    {
        $map = self::map($wire);
        $events = [];
        foreach (self::objectsRaw(self::need($map, 'MessageEvents')) as $event) {
            $details = $event['Details'] ?? null;
            $events[] = [
                'recipient' => self::need($event, 'Recipient'),
                'type' => self::need($event, 'Type'),
                'receivedAt' => self::need($event, 'ReceivedAt'),
                'details' => is_array($details) ? ($details['Summary'] ?? null) : null,
            ];
        }
        unset($map['MessageEvents']);
        $details = self::object($map);
        $details['events'] = $events;

        return $details;
    }

    /**
     * @return array<string, mixed>
     */
    public static function plans(mixed $wire): array
    {
        $map = self::map($wire);
        $plans = self::need($map, 'data');
        unset($map['data']);
        $catalog = self::object($map);
        $catalog['plans'] = self::convert($plans);

        return $catalog;
    }

    /**
     * @return array<string, mixed>
     */
    public static function contactList(mixed $wire): array
    {
        return ['contacts' => self::rows($wire), 'total' => self::map($wire)['total'] ?? null];
    }

    /**
     * @return array<string, mixed>
     */
    public static function contactUpsert(mixed $wire): array
    {
        return ['created' => self::need($wire, 'created'), 'contact' => self::row($wire)];
    }

    /**
     * @return array<string, mixed>
     */
    public static function deliveries(mixed $wire): array
    {
        return ['deliveries' => self::rows($wire), 'total' => self::need($wire, 'total')];
    }

    /**
     * The `Suppressions` member of the answer.
     *
     * @return list<array<string, mixed>>
     */
    public static function suppressions(mixed $wire): array
    {
        return self::objects(self::need($wire, 'Suppressions'));
    }

    /** For the operations that return nothing: the API's `{"ok": true}` is discarded. */
    public static function nothing(mixed $wire): mixed
    {
        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function objectsRaw(mixed $items): array
    {
        if (!is_array($items)) {
            throw new UnexpectedValueException('Expected a JSON array.');
        }
        $objects = [];
        foreach ($items as $item) {
            $objects[] = self::map($item);
        }

        return $objects;
    }
}
