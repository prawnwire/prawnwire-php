<?php

declare(strict_types=1);

namespace Prawnwire\Tests\Support;

use JsonException;
use RuntimeException;

/**
 * The test side of `mock-server.php`: starts the server process, arms it for one case and asks what it saw.
 */
final class MockServer
{
    /** @var resource */
    private $process;

    /** @var resource */
    private $input;

    /** @var resource */
    private $output;

    private int $port;

    private function __construct()
    {
        $pipes = [];
        $process = proc_open([PHP_BINARY, __DIR__ . '/mock-server.php'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => STDERR], $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Cannot start the mock server.');
        }
        $this->process = $process;
        $this->input = $pipes[0];
        $this->output = $pipes[1];
        $this->port = Cast::int($this->read()['port'] ?? null);
    }

    public static function start(): self
    {
        return new self();
    }

    /** The base URL of the mock, including `/v1`. */
    public function baseUrl(): string
    {
        return 'http://127.0.0.1:' . $this->port . '/v1';
    }

    /**
     * @param object|null $request the case's `request`, decoded with objects (so `{}` stays an object)
     * @param object|null $response the case's `response`, decoded the same way
     */
    public function arm(?object $request, ?object $response): void
    {
        $this->write(['cmd' => 'arm', 'request' => $request, 'response' => $response]);
        $this->read();
    }

    /**
     * Ends the case: waits until the server has seen the expected number of requests, frees held connections, and says
     * how many it saw and why any failed to match.
     *
     * @return array{count: int, mismatches: list<string>}
     */
    public function finish(int $expected): array
    {
        $this->write(['cmd' => 'finish', 'expected' => $expected]);
        $answer = $this->read();
        /** @var array{count: int, mismatches: list<string>} $answer */
        return $answer;
    }

    public function stop(): void
    {
        fwrite($this->input, "{\"cmd\":\"stop\"}\n");
        fclose($this->input);
        fclose($this->output);
        proc_close($this->process);
    }

    /**
     * @param array<string, mixed> $command
     */
    private function write(array $command): void
    {
        fwrite($this->input, json_encode($command, JSON_THROW_ON_ERROR) . "\n");
        fflush($this->input);
    }

    /**
     * @return array<string, mixed>
     */
    private function read(): array
    {
        $line = fgets($this->output);
        if ($line === false) {
            throw new RuntimeException('The mock server stopped answering.');
        }
        try {
            $decoded = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('The mock server answered with ' . $line, 0, $exception);
        }
        if (!is_array($decoded)) {
            throw new RuntimeException('The mock server answered with ' . $line);
        }
        /** @var array<string, mixed> $decoded */
        return $decoded;
    }
}
