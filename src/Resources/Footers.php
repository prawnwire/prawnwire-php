<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Email footers.
 */
final class Footers
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * List footers.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function list(): array
    {
        return $this->api->call('GET', '/footers', [], null, Wire::generic(...));
    }

    /**
     * Create a footer.
     *
     * Options: `name` (required), `placement`, `listBlocks` (required), `allBlocks` (required).
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function create(array $input): array
    {
        $checked = Input::check('footers.create', $input, ['name', 'placement', 'listBlocks', 'allBlocks'], ['name', 'listBlocks', 'allBlocks'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/footers', [], Input::object($body), Wire::generic(...));
    }

    /**
     * Change a footer and the emails that use it.
     *
     * Options: `name`, `placement`, `listBlocks`, `allBlocks`, `revision` (required).
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function update(string $footerId, array $input): array
    {
        $checked = Input::check('footers.update', $input, ['name', 'placement', 'listBlocks', 'allBlocks', 'revision'], ['revision'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('PATCH', '/footers/' . Api::segment($footerId), [], Input::object($body), Wire::generic(...));
    }

    /**
     * Delete a footer.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function delete(string $footerId): array
    {
        return $this->api->call('DELETE', '/footers/' . Api::segment($footerId), [], null, Wire::generic(...));
    }

    /**
     * Make a footer the organization's default.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function setDefault(string $footerId): array
    {
        return $this->api->call('POST', '/footers/' . Api::segment($footerId) . '/default', [], null, Wire::generic(...));
    }
}
