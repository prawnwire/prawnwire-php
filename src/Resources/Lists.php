<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Mailing lists.
 */
final class Lists
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * Each entry has `id`, `name`, `doubleOptIn`, `memberCount` and `createdAt`.
     *
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        return $this->api->call('GET', '/lists', [], null, Wire::rows(...));
    }

    /**
     * Create a list.
     *
     * Options: `name` (required), `doubleOptIn`, `newsletterDomainId`, `fromLabel`, `fromName`, `replyTo`, `autoBcc`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function create(array $input): array
    {
        $checked = Input::check('lists.create', $input, ['name', 'doubleOptIn', 'newsletterDomainId', 'fromLabel', 'fromName', 'replyTo', 'autoBcc'], ['name'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/lists', [], Input::object($body), Wire::generic(...));
    }

    /**
     * A list with its settings.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function get(string $listId): array
    {
        return $this->api->call('GET', '/lists/' . Api::segment($listId), [], null, Wire::generic(...));
    }

    /**
     * Change a list.
     *
     * Options: `name`, `doubleOptIn`, `newsletterDomainId`, `fromLabel`, `fromName`, `replyTo`, `autoBcc`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function update(string $listId, array $input = []): array
    {
        $checked = Input::check('lists.update', $input, ['name', 'doubleOptIn', 'newsletterDomainId', 'fromLabel', 'fromName', 'replyTo', 'autoBcc'], [], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('PATCH', '/lists/' . Api::segment($listId), [], Input::object($body), Wire::generic(...));
    }

    /**
     * Delete a list; its contacts stay.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function delete(string $listId): array
    {
        return $this->api->call('DELETE', '/lists/' . Api::segment($listId), [], null, Wire::generic(...));
    }

    /**
     * Give a list its own footer, or null for the default.
     *
     * Options: `footerId` (required).
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function setFooter(string $listId, array $input): array
    {
        $checked = Input::check('lists.setFooter', $input, ['footerId'], ['footerId'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('PUT', '/lists/' . Api::segment($listId) . '/footer', [], Input::object($body), Wire::generic(...));
    }
}
