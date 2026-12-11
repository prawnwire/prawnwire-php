<?php

declare(strict_types=1);

namespace Prawnwire\Http;

/**
 * One HTTP request, ready to send. `body` is null when there is none.
 */
final class Request
{
    /**
     * @param array<string, string> $headers
     * @param int $timeoutMs milliseconds for the whole exchange, or 0 for no limit
     */
    public function __construct(
        public readonly string $method,
        public readonly string $url,
        public readonly array $headers,
        public readonly ?string $body,
        public readonly int $timeoutMs,
    ) {
    }

    /**
     * The headers carry the API key, so a dump of a request leaves them out.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return ['method' => $this->method, 'url' => $this->url, 'headers' => '[redacted]', 'timeoutMs' => $this->timeoutMs];
    }
}
