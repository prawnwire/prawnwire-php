<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * The addresses the organization will not send to.
 */
final class Suppressions
{
    private const PATH = '/message-streams/outbound/suppressions';

    public function __construct(private readonly Api $api)
    {
    }

    /**
     * Options: `reason`, `origin`, `fromDate`, `toDate`, `emailAddress`. Each entry has `emailAddress`,
     * `suppressionReason`, `origin` and `createdAt`.
     *
     * @param array<string, mixed> $params
     * @return list<array<string, mixed>>
     */
    public function list(array $params = []): array
    {
        $names = [
            'reason' => 'SuppressionReason', 'origin' => 'Origin', 'fromDate' => 'fromdate', 'toDate' => 'todate',
            'emailAddress' => 'EmailAddress',
        ];
        $query = Input::query(Input::check('suppressions.list', $params, array_keys($names)), $names);

        return $this->api->call('GET', self::PATH . '/dump', $query, null, Wire::suppressions(...));
    }

    /**
     * Suppresses addresses. Returns one entry per address with `emailAddress`, `status` and `message`.
     *
     * @param string|list<string> $addresses
     * @return list<array<string, mixed>>
     */
    public function create(string|array $addresses): array
    {
        return $this->api->call('POST', self::PATH, [], self::body($addresses), Wire::suppressions(...));
    }

    /**
     * Reactivates suppressed addresses. Returns one entry per address with `emailAddress`, `status` and `message`.
     *
     * @param string|list<string> $addresses
     * @return list<array<string, mixed>>
     */
    public function delete(string|array $addresses): array
    {
        return $this->api->call('POST', self::PATH . '/delete', [], self::body($addresses), Wire::suppressions(...));
    }

    /**
     * @param string|list<string> $addresses
     * @return array{Suppressions: list<array{EmailAddress: string}>}
     */
    private static function body(string|array $addresses): array
    {
        $entries = [];
        foreach (is_string($addresses) ? [$addresses] : Input::strings($addresses, 'addresses') as $address) {
            $entries[] = ['EmailAddress' => $address];
        }

        return ['Suppressions' => $entries];
    }

    /**
     * How long hard bounces stay suppressed.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function settings(string $stream): array
    {
        return $this->api->call('GET', '/message-streams/' . Api::segment($stream) . '/suppressions/settings', [], null, Wire::generic(...));
    }

    /**
     * Lift hard bounces after a number of days, or keep them.
     *
     * Options: `hardBounceExpiryDays` (required).
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function updateSettings(string $stream, array $input): array
    {
        $checked = Input::check('suppressions.updateSettings', $input, ['hardBounceExpiryDays'], ['hardBounceExpiryDays'], []);
        $body = Input::pick($checked, ['hardBounceExpiryDays' => 'HardBounceExpiryDays']);
        return $this->api->call('PUT', '/message-streams/' . Api::segment($stream) . '/suppressions/settings', [], Input::object($body), Wire::generic(...));
    }
}
