<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Goals a campaign is measured against.
 */
final class Goals
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * Goals.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function list(): array
    {
        return $this->api->call('GET', '/goals', [], null, Wire::generic(...));
    }

    /**
     * Create a goal.
     *
     * Options: `name` (required), `segmentId`, `rule` (required), `windowDays` (required).
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function create(array $input): array
    {
        $checked = Input::check('goals.create', $input, ['name', 'segmentId', 'rule', 'windowDays'], ['name', 'rule', 'windowDays'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/goals', [], Input::object($body), Wire::generic(...));
    }

    /**
     * Change a goal.
     *
     * Options: `name`, `segmentId`, `rule`, `windowDays`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function update(string $goalId, array $input = []): array
    {
        $checked = Input::check('goals.update', $input, ['name', 'segmentId', 'rule', 'windowDays'], [], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('PATCH', '/goals/' . Api::segment($goalId), [], Input::object($body), Wire::generic(...));
    }

    /**
     * Delete a goal.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function delete(string $goalId): array
    {
        return $this->api->call('DELETE', '/goals/' . Api::segment($goalId), [], null, Wire::generic(...));
    }
}
