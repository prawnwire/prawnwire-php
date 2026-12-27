<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Folders for campaigns, flows and components.
 */
final class Folders
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * Folders of a kind.
     *
     * Options: `kind` (required).
     *
     * @param array<string, mixed> $params
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function list(array $params = []): array
    {
        $query = Input::query(Input::check('folders.list', $params, ['kind'], ['kind']), ['kind' => 'kind']);
        return $this->api->call('GET', '/folders', $query, null, Wire::generic(...));
    }

    /**
     * Create a folder.
     *
     * Options: `kind` (required), `name` (required).
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function create(array $input): array
    {
        $checked = Input::check('folders.create', $input, ['kind', 'name'], ['kind', 'name'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/folders', [], Input::object($body), Wire::generic(...));
    }

    /**
     * Rename a folder.
     *
     * Options: `name` (required).
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function rename(string $folderId, array $input): array
    {
        $checked = Input::check('folders.rename', $input, ['name'], ['name'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('PATCH', '/folders/' . Api::segment($folderId), [], Input::object($body), Wire::generic(...));
    }

    /**
     * Delete a folder; its items stay.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function delete(string $folderId): array
    {
        return $this->api->call('DELETE', '/folders/' . Api::segment($folderId), [], null, Wire::generic(...));
    }

    /**
     * Move an item into a folder, or out.
     *
     * Options: `kind` (required), `itemId` (required), `folderId` (required).
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function move(array $input): array
    {
        $checked = Input::check('folders.move', $input, ['kind', 'itemId', 'folderId'], ['kind', 'itemId', 'folderId'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/folders/move', [], Input::object($body), Wire::generic(...));
    }
}
