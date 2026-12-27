<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Images for emails.
 */
final class Assets
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * Page the image library, newest first.
     *
     * Options: `limit`, `offset`.
     *
     * @param array<string, mixed> $params
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function list(array $params = []): array
    {
        $query = Input::query(Input::check('assets.list', $params, ['limit', 'offset'], []), ['limit' => 'limit', 'offset' => 'offset']);
        return $this->api->call('GET', '/assets', $query, null, Wire::generic(...));
    }

    /**
     * Upload an image, prepared for email.
     *
     * Options: `name` (required), `alt` (required), `data` (required).
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function upload(array $input): array
    {
        $checked = Input::check('assets.upload', $input, ['name', 'alt', 'data'], ['name', 'alt', 'data'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/assets', [], Input::object($body), Wire::generic(...));
    }

    /**
     * Change an image's name or alt text.
     *
     * Options: `name`, `alt`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function update(string $assetId, array $input = []): array
    {
        $checked = Input::check('assets.update', $input, ['name', 'alt'], [], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('PATCH', '/assets/' . Api::segment($assetId), [], Input::object($body), Wire::generic(...));
    }

    /**
     * Remove an image from the library.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function delete(string $assetId): array
    {
        return $this->api->call('DELETE', '/assets/' . Api::segment($assetId), [], null, Wire::generic(...));
    }
}
