<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Custom contact fields.
 */
final class Fields
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * Each entry has `key`, `label` and `type`.
     *
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        return $this->api->call('GET', '/fields', [], null, Wire::rows(...));
    }

    /**
     * Create a contact field.
     *
     * Options: `key` (required), `label` (required), `type` (required).
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function create(array $input): array
    {
        $checked = Input::check('fields.create', $input, ['key', 'label', 'type'], ['key', 'label', 'type'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/fields', [], Input::object($body), Wire::generic(...));
    }

    /**
     * Delete a contact field.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function delete(string $key): array
    {
        return $this->api->call('DELETE', '/fields/' . Api::segment($key), [], null, Wire::generic(...));
    }
}
