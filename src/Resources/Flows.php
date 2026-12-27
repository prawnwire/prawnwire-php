<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Automated flows.
 */
final class Flows
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * List flows.
     *
     * Options: `listId`.
     *
     * @param array<string, mixed> $params
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function list(array $params = []): array
    {
        $query = Input::query(Input::check('flows.list', $params, ['listId'], []), ['listId' => 'list_id']);
        return $this->api->call('GET', '/flows', $query, null, Wire::generic(...));
    }

    /**
     * Create a flow, off.
     *
     * Options: `listId` (required), `name` (required), `trigger` (required), `reentry`, `reentryDays`, `segmentId`, `audience`, `steps` (required).
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function create(array $input): array
    {
        $checked = Input::check('flows.create', $input, ['listId', 'name', 'trigger', 'reentry', 'reentryDays', 'segmentId', 'audience', 'steps'], ['listId', 'name', 'trigger', 'steps'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/flows', [], Input::object($body), Wire::generic(...));
    }

    /**
     * A flow with its steps and each email's sends.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function get(string $flowId): array
    {
        return $this->api->call('GET', '/flows/' . Api::segment($flowId), [], null, Wire::generic(...));
    }

    /**
     * Edit a flow, naming the revision it edits.
     *
     * Options: `revision` (required), `name`, `trigger`, `reentry`, `reentryDays`, `segmentId`, `audience`, `steps`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function update(string $flowId, array $input): array
    {
        $checked = Input::check('flows.update', $input, ['revision', 'name', 'trigger', 'reentry', 'reentryDays', 'segmentId', 'audience', 'steps'], ['revision'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('PATCH', '/flows/' . Api::segment($flowId), [], Input::object($body), Wire::generic(...));
    }

    /**
     * Copy a flow, off.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function duplicate(string $flowId): array
    {
        return $this->api->call('POST', '/flows/' . Api::segment($flowId) . '/duplicate', [], null, Wire::generic(...));
    }

    /**
     * Turn a flow on.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function turnOn(string $flowId): array
    {
        return $this->api->call('POST', '/flows/' . Api::segment($flowId) . '/turn-on', [], null, Wire::generic(...));
    }

    /**
     * Turn a flow off.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function turnOff(string $flowId): array
    {
        return $this->api->call('POST', '/flows/' . Api::segment($flowId) . '/turn-off', [], null, Wire::generic(...));
    }

    /**
     * Pause a flow, keeping every run where it is.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function pause(string $flowId): array
    {
        return $this->api->call('POST', '/flows/' . Api::segment($flowId) . '/pause', [], null, Wire::generic(...));
    }

    /**
     * Resume a paused flow.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function resume(string $flowId): array
    {
        return $this->api->call('POST', '/flows/' . Api::segment($flowId) . '/resume', [], null, Wire::generic(...));
    }

    /**
     * End every run of a flow.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function stop(string $flowId): array
    {
        return $this->api->call('POST', '/flows/' . Api::segment($flowId) . '/stop', [], null, Wire::generic(...));
    }

    /**
     * Add contacts who already match.
     *
     * Options: `scope` (required), `dryRun`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function backfill(string $flowId, array $input): array
    {
        $checked = Input::check('flows.backfill', $input, ['scope', 'dryRun'], ['scope'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/flows/' . Api::segment($flowId) . '/backfill', [], Input::object($body), Wire::generic(...));
    }

    /**
     * Runs, each step's results and each split test's lanes.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function report(string $flowId): array
    {
        return $this->api->call('GET', '/flows/' . Api::segment($flowId) . '/report', [], null, Wire::generic(...));
    }
}
