<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Events about your contacts. They start flows and show in a contact's history.
 */
final class Events
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * Send an event about a contact.
     *
     * Options: `name` (required), `email`, `userId`, `properties`, `fields`, `lists`, `consentStatement`, `occurredAt`, `idempotencyKey`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function send(array $input): array
    {
        $checked = Input::check('events.send', $input, ['name', 'email', 'userId', 'properties', 'fields', 'lists', 'consentStatement', 'occurredAt', 'idempotencyKey'], ['name'], []);
        $body = Input::wireKeys(array_diff_key($checked, ['idempotencyKey' => 'x']));
        $headers = isset($checked['idempotencyKey']) ? ['Idempotency-Key' => Input::string($checked['idempotencyKey'], 'idempotencyKey')] : [];
        return $this->api->call('POST', '/events', [], Input::object($body), Wire::generic(...), $headers);
    }

    /**
     * Record up to 1,000 events.
     *
     * @param list<array<string, mixed>> $events
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function batch(array $events): array
    {
        return $this->api->call('POST', '/events/batch', [], ['events' => Input::wireKeys($events)], Wire::generic(...));
    }

    /**
     * List event names.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function names(): array
    {
        return $this->api->call('GET', '/events/names', [], null, Wire::generic(...));
    }

    /**
     * Declare an event name and its property types.
     *
     * Options: `name` (required), `properties`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function declare(array $input): array
    {
        $checked = Input::check('events.declare', $input, ['name', 'properties'], ['name'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/events/names', [], Input::object($body), Wire::generic(...));
    }
}
