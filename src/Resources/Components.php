<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Reusable blocks for emails.
 */
final class Components
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * List components.
     *
     * Options: `folderId`.
     *
     * @param array<string, mixed> $params
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function list(array $params = []): array
    {
        $query = Input::query(Input::check('components.list', $params, ['folderId'], []), ['folderId' => 'folder_id']);
        return $this->api->call('GET', '/components', $query, null, Wire::generic(...));
    }

    /**
     * Create a component.
     *
     * Options: `name` (required), `blocks` (required).
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function create(array $input): array
    {
        $checked = Input::check('components.create', $input, ['name', 'blocks'], ['name', 'blocks'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/components', [], Input::object($body), Wire::generic(...));
    }

    /**
     * A component and where it is used.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function get(string $componentId): array
    {
        return $this->api->call('GET', '/components/' . Api::segment($componentId), [], null, Wire::generic(...));
    }

    /**
     * Change a component and its unedited copies.
     *
     * Options: `name`, `blocks`, `confirm`, `revision` (required).
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function update(string $componentId, array $input): array
    {
        $checked = Input::check('components.update', $input, ['name', 'blocks', 'confirm', 'revision'], ['revision'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('PATCH', '/components/' . Api::segment($componentId), [], Input::object($body), Wire::generic(...));
    }

    /**
     * Delete a component.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function delete(string $componentId): array
    {
        return $this->api->call('DELETE', '/components/' . Api::segment($componentId), [], null, Wire::generic(...));
    }
}
