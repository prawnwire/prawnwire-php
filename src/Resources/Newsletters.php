<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Render, check and test an email before it goes out.
 */
final class Newsletters
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * Render an email as one reader gets it.
     *
     * Options: `campaignId`, `templateId`, `blocks`, `markup`, `html`, `subject`, `listId`, `contact`, `sample`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function render(array $input = []): array
    {
        $checked = Input::check('newsletters.render', $input, ['campaignId', 'templateId', 'blocks', 'markup', 'html', 'subject', 'listId', 'contact', 'sample'], [], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/newsletters/render', [], Input::object($body), Wire::generic(...));
    }

    /**
     * Run the pre-send checks.
     *
     * Options: `campaignId`, `templateId`, `blocks`, `markup`, `html`, `subject`, `listId`, `kind`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function check(array $input = []): array
    {
        $checked = Input::check('newsletters.check', $input, ['campaignId', 'templateId', 'blocks', 'markup', 'html', 'subject', 'listId', 'kind'], [], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/newsletters/check', [], Input::object($body), Wire::generic(...));
    }

    /**
     * Send a test copy of a campaign to the team.
     *
     * Options: `campaignId` (required), `recipients` (required).
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function test(array $input): array
    {
        $checked = Input::check('newsletters.test', $input, ['campaignId', 'recipients'], ['campaignId', 'recipients'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/newsletters/test', [], Input::object($body), Wire::generic(...));
    }
}
