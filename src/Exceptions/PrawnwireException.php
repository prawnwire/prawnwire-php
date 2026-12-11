<?php

declare(strict_types=1);

namespace Prawnwire\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Every failure of the client: an API refusal, a network failure, a timeout or an answer the client cannot read.
 *
 * - `status` is the HTTP status, or 0 when no HTTP response arrived or the request was never sent.
 * - `errorCode` is the API's code: the integer `ErrorCode` of the email routes (300, 406, 701...) or the string
 *   code of the other routes ("not_found", "daily_cap"...). The client's own codes are strings: "missing_api_key",
 *   "network_error", "timeout", "invalid_response" and "http_error" (an answer that is not the API's JSON).
 * - `getMessage()` is a human readable message.
 * - `retryAfter` is the number of seconds from `Retry-After` on an HTTP 429, else null.
 *
 * For an integer `errorCode`, `getCode()` returns the same number.
 */
final class PrawnwireException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly int|string $errorCode,
        public readonly ?int $retryAfter = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, is_int($errorCode) ? $errorCode : 0, $previous);
    }
}
