<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Email themes.
 */
final class Themes
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * List themes.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function list(): array
    {
        return $this->api->call('GET', '/themes', [], null, Wire::generic(...));
    }

    /**
     * Create a theme.
     *
     * Options: `name` (required), `style` (required).
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function create(array $input): array
    {
        $checked = Input::check('themes.create', $input, ['name', 'style'], ['name', 'style'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/themes', [], Input::object($body), Wire::generic(...));
    }

    /**
     * Change a theme and restyle the emails built with it.
     *
     * Options: `name`, `style`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function update(string $themeId, array $input = []): array
    {
        $checked = Input::check('themes.update', $input, ['name', 'style'], [], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('PATCH', '/themes/' . Api::segment($themeId), [], Input::object($body), Wire::generic(...));
    }

    /**
     * Delete a theme.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function delete(string $themeId): array
    {
        return $this->api->call('DELETE', '/themes/' . Api::segment($themeId), [], null, Wire::generic(...));
    }

    /**
     * Make a theme the one new emails start with.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function setDefault(string $themeId): array
    {
        return $this->api->call('POST', '/themes/' . Api::segment($themeId) . '/default', [], null, Wire::generic(...));
    }
}
