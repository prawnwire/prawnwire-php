<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Newsletter campaigns.
 */
final class Campaigns
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * List campaigns, newest first.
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
        $query = Input::query(Input::check('campaigns.list', $params, ['limit', 'offset'], []), ['limit' => 'limit', 'offset' => 'offset']);
        return $this->api->call('GET', '/campaigns', $query, null, Wire::generic(...));
    }

    /**
     * Create a draft.
     *
     * Options: `listId` (required), `segmentId`, `templateId`, `subject` (required), `fromLabel` (required), `fromName` (required), `replyTo`, `linkTracking`, `openTracking`, `sendTiming`, `sendLocalMinute`, `blocks`, `markup`, `html`, `text`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function create(array $input): array
    {
        $checked = Input::check('campaigns.create', $input, ['listId', 'segmentId', 'templateId', 'subject', 'fromLabel', 'fromName', 'replyTo', 'linkTracking', 'openTracking', 'sendTiming', 'sendLocalMinute', 'blocks', 'markup', 'html', 'text'], ['listId', 'subject', 'fromLabel', 'fromName'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/campaigns', [], Input::object($body), Wire::generic(...));
    }

    /**
     * A campaign with its body.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function get(string $campaignId): array
    {
        return $this->api->call('GET', '/campaigns/' . Api::segment($campaignId), [], null, Wire::generic(...));
    }

    /**
     * Edit a draft, naming the revision it edits.
     *
     * Options: `revision` (required), `listId`, `segmentId`, `templateId`, `subject`, `fromLabel`, `fromName`, `replyTo`, `linkTracking`, `openTracking`, `sendTiming`, `sendLocalMinute`, `blocks`, `markup`, `html`, `text`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function update(string $campaignId, array $input): array
    {
        $checked = Input::check('campaigns.update', $input, ['revision', 'listId', 'segmentId', 'templateId', 'subject', 'fromLabel', 'fromName', 'replyTo', 'linkTracking', 'openTracking', 'sendTiming', 'sendLocalMinute', 'blocks', 'markup', 'html', 'text'], ['revision'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('PATCH', '/campaigns/' . Api::segment($campaignId), [], Input::object($body), Wire::generic(...));
    }

    /**
     * Copy a campaign into a new draft.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function duplicate(string $campaignId): array
    {
        return $this->api->call('POST', '/campaigns/' . Api::segment($campaignId) . '/duplicate', [], null, Wire::generic(...));
    }

    /**
     * Send a draft to its checks.
     *
     * Options: `sendAt`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function submit(string $campaignId, array $input = []): array
    {
        $checked = Input::check('campaigns.submit', $input, ['sendAt'], [], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/campaigns/' . Api::segment($campaignId) . '/submit', [], $body === [] ? null : Input::object($body), Wire::generic(...));
    }

    /**
     * Send a draft to its checks, to start at a set time.
     *
     * Options: `sendAt` (required).
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function schedule(string $campaignId, array $input): array
    {
        $checked = Input::check('campaigns.schedule', $input, ['sendAt'], ['sendAt'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/campaigns/' . Api::segment($campaignId) . '/schedule', [], Input::object($body), Wire::generic(...));
    }

    /**
     * Pause a scheduled or sending campaign.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function pause(string $campaignId): array
    {
        return $this->api->call('POST', '/campaigns/' . Api::segment($campaignId) . '/pause', [], null, Wire::generic(...));
    }

    /**
     * Continue a campaign you paused.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function resume(string $campaignId): array
    {
        return $this->api->call('POST', '/campaigns/' . Api::segment($campaignId) . '/resume', [], null, Wire::generic(...));
    }

    /**
     * Stop a campaign for good.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function cancel(string $campaignId): array
    {
        return $this->api->call('POST', '/campaigns/' . Api::segment($campaignId) . '/cancel', [], null, Wire::generic(...));
    }

    /**
     * Where a campaign stands and how it did.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function report(string $campaignId): array
    {
        return $this->api->call('GET', '/campaigns/' . Api::segment($campaignId) . '/report', [], null, Wire::generic(...));
    }

    /**
     * Attach a goal to a campaign before it sends, or detach it.
     *
     * Options: `goalId` (required).
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function attachGoal(string $campaignId, array $input): array
    {
        $checked = Input::check('campaigns.attachGoal', $input, ['goalId'], ['goalId'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/campaigns/' . Api::segment($campaignId) . '/goal', [], Input::object($body), Wire::generic(...));
    }
}
