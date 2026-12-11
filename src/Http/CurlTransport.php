<?php

declare(strict_types=1);

namespace Prawnwire\Http;

use CurlHandle;
use Prawnwire\Exceptions\PrawnwireException;

/**
 * The default transport: one cURL handle per request, so a client holds no per-request state.
 */
final class CurlTransport implements Transport
{
    public function send(Request $request): Response
    {
        $handle = curl_init();
        $responseHeaders = [];

        $headerLines = [];
        foreach ($request->headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }
        // cURL adds both of these on its own for a POST: switch them off.
        $headerLines[] = 'Expect:';
        if ($request->body === null) {
            $headerLines[] = 'Content-Type:';
        }

        /** @var array<int, mixed> $options */
        $options = [
            CURLOPT_URL => $request->url,
            CURLOPT_CUSTOMREQUEST => $request->method,
            CURLOPT_HTTPHEADER => $headerLines,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_NOSIGNAL => true,
            CURLOPT_TIMEOUT_MS => $request->timeoutMs,
            CURLOPT_HEADERFUNCTION => static function (CurlHandle $curl, string $line) use (&$responseHeaders): int {
                if (str_starts_with($line, 'HTTP/')) {
                    // A new status line: an interim answer such as 100 Continue is not the answer.
                    $responseHeaders = [];
                } elseif (($colon = strpos($line, ':')) !== false) {
                    $responseHeaders[strtolower(trim(substr($line, 0, $colon)))] = trim(substr($line, $colon + 1));
                }

                return strlen($line);
            },
        ];
        if ($request->body !== null || in_array($request->method, ['POST', 'PUT', 'PATCH'], true)) {
            $options[CURLOPT_POSTFIELDS] = $request->body ?? '';
        }
        foreach ($options as $option => $value) {
            curl_setopt($handle, $option, $value);
        }

        $body = curl_exec($handle);
        if (!is_string($body)) {
            $number = curl_errno($handle);
            if ($number === CURLE_OPERATION_TIMEDOUT) {
                throw new PrawnwireException(sprintf('The request timed out after %d ms.', $request->timeoutMs), 0, 'timeout');
            }
            $reason = curl_error($handle);
            throw new PrawnwireException(
                'Could not reach the Prawnwire API' . ($reason !== '' ? ': ' . $reason : ''),
                0,
                'network_error',
            );
        }

        return new Response((int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE), $responseHeaders, $body);
    }
}
