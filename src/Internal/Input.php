<?php

declare(strict_types=1);

namespace Prawnwire\Internal;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;
use stdClass;

/**
 * Checks what the caller passes in and writes it the way the API wants it. Pure functions.
 *
 * A wrong call (an unknown option, a missing required one, a value of the wrong type) is a mistake in the caller's
 * code, so it throws an InvalidArgumentException before any request is made. It is not a PrawnwireException.
 */
final class Input
{
    private function __construct()
    {
    }

    /**
     * Rejects unknown and missing options and drops the ones set to null.
     *
     * @param array<mixed> $input
     * @param list<string> $allowed
     * @param list<string> $required
     * @param list<string> $nullable options where an explicit null is sent as null; everywhere else null means "not set"
     * @return array<string, mixed>
     */
    public static function check(string $operation, array $input, array $allowed, array $required = [], array $nullable = []): array
    {
        $checked = [];
        foreach ($input as $name => $value) {
            $name = (string) $name;
            if (!in_array($name, $allowed, true)) {
                throw new InvalidArgumentException(sprintf('%s: unknown option "%s". Known options: %s.', $operation, $name, implode(', ', $allowed)));
            }
            if ($value !== null || in_array($name, $nullable, true)) {
                $checked[$name] = $value;
            }
        }
        foreach ($required as $name) {
            if (!array_key_exists($name, $checked) || ($checked[$name] === null && !in_array($name, $nullable, true))) {
                throw new InvalidArgumentException(sprintf('%s: "%s" is required.', $operation, $name));
            }
        }

        return $checked;
    }

    /** Keys whose value is the caller's own data or a free form document: their keys are never renamed. */
    private const VERBATIM = [
        'fields', 'metadata', 'properties', 'templateModel', 'testRenderModel', 'suggestedTemplateModel', 'blocks', 'trigger', 'config',
        'scope', 'criteria', 'rule', 'style', 'listBlocks', 'allBlocks', 'goal', 'lanes', 'steps', 'lists', 'event', 'email',
    ];

    /**
     * The items of a batch with their keys in the API's snake_case (`userId` becomes `user_id`).
     *
     * @param array<mixed> $items
     * @return array<mixed>
     */
    public static function wireKeys(array $items): array
    {
        $wire = [];
        foreach ($items as $key => $value) {
            if (is_int($key)) {
                $wire[$key] = is_array($value) ? self::wireKeys($value) : $value;
                continue;
            }
            $name = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $key));
            $wire[$name] = is_array($value) && !in_array($key, self::VERBATIM, true) ? self::wireKeys($value) : $value;
        }

        return $wire;
    }

    public static function string(mixed $value, string $what): string
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException(sprintf('%s must be a string.', $what));
        }

        return $value;
    }

    public static function bool(mixed $value, string $what): bool
    {
        if (!is_bool($value)) {
            throw new InvalidArgumentException(sprintf('%s must be true or false.', $what));
        }

        return $value;
    }

    /**
     * @return list<string>
     */
    public static function strings(mixed $value, string $what): array
    {
        if (!is_array($value)) {
            throw new InvalidArgumentException(sprintf('%s must be a list of strings.', $what));
        }
        $strings = [];
        foreach ($value as $item) {
            $strings[] = self::string($item, $what);
        }

        return $strings;
    }

    /** One address or a list of them, as the comma separated text the email routes take. */
    public static function joined(mixed $value, string $what): string
    {
        return is_string($value) ? $value : implode(', ', self::strings($value, $what));
    }

    /**
     * @return array<string, mixed>
     */
    public static function map(mixed $value, string $what): array
    {
        if (!is_array($value)) {
            throw new InvalidArgumentException(sprintf('%s must be an array.', $what));
        }
        /** @var array<string, mixed> $value */
        return $value;
    }

    /** A JSON object, also when it is empty. */
    public static function object(mixed $values): stdClass
    {
        return (object) $values;
    }

    /** A date-time object becomes ISO 8601 in UTC with a trailing Z. A string is sent unchanged. */
    public static function date(mixed $value, string $what): string
    {
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.v\Z');
        }

        return self::string($value, $what);
    }

    /**
     * The query parameters the caller set, as strings. `$names` maps an option to its parameter name.
     *
     * @param array<string, mixed> $input
     * @param array<string, string> $names
     * @return array<string, string>
     */
    public static function query(array $input, array $names): array
    {
        $query = [];
        foreach ($names as $option => $parameter) {
            if (!isset($input[$option])) {
                continue;
            }
            $value = $input[$option];
            if ($value instanceof DateTimeInterface) {
                $query[$parameter] = self::date($value, $option);
            } elseif (is_bool($value)) {
                $query[$parameter] = $value ? 'true' : 'false';
            } elseif (is_int($value) || is_float($value) || is_string($value)) {
                $query[$parameter] = (string) $value;
            } else {
                throw new InvalidArgumentException(sprintf('%s must be a string, a number or a date.', $option));
            }
        }

        return $query;
    }

    /**
     * The options the caller set, under the names the API uses.
     *
     * @param array<string, mixed> $input
     * @param array<string, string> $names
     * @return array<string, mixed>
     */
    public static function pick(array $input, array $names): array
    {
        $picked = [];
        foreach ($names as $option => $field) {
            if (array_key_exists($option, $input)) {
                $picked[$field] = $input[$option];
            }
        }

        return $picked;
    }

    /**
     * Agent mailbox recipients: an address, a `{name, address}` pair, or a list of either.
     *
     * @return list<string|array{name: string|null, address: string}>
     */
    public static function agentRecipients(mixed $value, string $what): array
    {
        if (is_string($value)) {
            return [$value];
        }
        if (!is_array($value)) {
            throw new InvalidArgumentException(sprintf('%s must be an address, a name and address pair, or a list of them.', $what));
        }
        $items = array_key_exists('address', $value) ? [$value] : $value;
        $recipients = [];
        foreach ($items as $item) {
            if (is_string($item)) {
                $recipients[] = $item;
            } elseif (is_array($item) && is_string($item['address'] ?? null)) {
                $name = $item['name'] ?? null;
                $recipients[] = ['name' => is_string($name) ? $name : null, 'address' => $item['address']];
            } else {
                throw new InvalidArgumentException(sprintf('%s must be an address, a name and address pair, or a list of them.', $what));
            }
        }

        return $recipients;
    }
}
