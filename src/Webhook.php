<?php

declare(strict_types=1);

namespace Prawnwire;

/**
 * Verifying the signature of a webhook Prawnwire sends to your endpoint.
 */
final class Webhook
{
    /** The header that carries the signature: `Prawnwire-Signature: t=<unix seconds>,v1=<hex>`. */
    public const SIGNATURE_HEADER = 'Prawnwire-Signature';

    private function __construct()
    {
    }

    /**
     * Checks the `Prawnwire-Signature` header of a delivery. Returns true only for a genuine, fresh one.
     *
     * A malformed header, a wrong signature and an expired one all return false. Nothing is thrown and nothing goes
     * over the network.
     *
     * @param string $payload the request body exactly as received, before any JSON parsing
     * @param string $header the value of the `Prawnwire-Signature` header
     * @param string $secret the endpoint secret, `whsec_...`, as returned when the endpoint was created
     * @param int $toleranceSeconds how far the signed time may be from now, either way; a signature exactly this old is accepted
     * @param int|null $now the current Unix time in seconds; defaults to the clock, set it in tests
     */
    public static function verifySignature(
        string $payload,
        string $header,
        #[\SensitiveParameter]
        string $secret,
        int $toleranceSeconds = 300,
        ?int $now = null,
    ): bool {
        $parts = [];
        foreach (explode(',', $header) as $part) {
            $equals = strpos($part, '=');
            if ($equals !== false) {
                $parts[trim(substr($part, 0, $equals))] ??= trim(substr($part, $equals + 1));
            }
        }
        $timestamp = $parts['t'] ?? '';
        $signature = $parts['v1'] ?? '';
        if (preg_match('/\A[0-9]+\z/', $timestamp) !== 1 || preg_match('/\A(?:[0-9a-fA-F]{2})+\z/', $signature) !== 1) {
            return false;
        }
        if (abs(($now ?? time()) - (int) $timestamp) > $toleranceSeconds) {
            return false;
        }
        $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret, true);
        $given = hex2bin($signature);

        return $given !== false && hash_equals($expected, $given);
    }
}
