<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Saved segments of a list.
 */
final class Segments
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * A list's segments.
     *
     * Options: `listId` (required).
     *
     * @param array<string, mixed> $params
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function list(array $params = []): array
    {
        $query = Input::query(Input::check('segments.list', $params, ['listId'], ['listId']), ['listId' => 'list_id']);
        return $this->api->call('GET', '/segments', $query, null, Wire::generic(...));
    }

    /**
     * Save a segment.
     *
     * Options: `listId` (required), `name` (required), `criteria` (required).
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function create(array $input): array
    {
        $checked = Input::check('segments.create', $input, ['listId', 'name', 'criteria'], ['listId', 'name', 'criteria'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/segments', [], Input::object($body), Wire::generic(...));
    }

    /**
     * Count who criteria match, before saving.
     *
     * Options: `listId` (required), `criteria` (required).
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function count(array $input): array
    {
        $checked = Input::check('segments.count', $input, ['listId', 'criteria'], ['listId', 'criteria'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/segments/count', [], Input::object($body), Wire::generic(...));
    }

    /**
     * Change a segment.
     *
     * Options: `name`, `criteria`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function update(string $segmentId, array $input = []): array
    {
        $checked = Input::check('segments.update', $input, ['name', 'criteria'], [], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('PATCH', '/segments/' . Api::segment($segmentId), [], Input::object($body), Wire::generic(...));
    }

    /**
     * Delete a segment no campaign, flow or goal uses.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function delete(string $segmentId): array
    {
        return $this->api->call('DELETE', '/segments/' . Api::segment($segmentId), [], null, Wire::generic(...));
    }
}
