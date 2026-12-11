<?php

declare(strict_types=1);

namespace Prawnwire\Tests\Support;

use Prawnwire\Http\Request;
use Prawnwire\Http\Response;
use Prawnwire\Http\Transport;

/**
 * A transport that answers with a fixed response and remembers the requests it was given.
 */
final class FakeTransport implements Transport
{
    /** @var list<Request> */
    public array $requests = [];

    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        private readonly int $status = 200,
        private readonly string $body = '{"data":[]}',
        private readonly array $headers = [],
    ) {
    }

    public function send(Request $request): Response
    {
        $this->requests[] = $request;

        return new Response($this->status, $this->headers, $this->body);
    }
}
