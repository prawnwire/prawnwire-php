<?php

/**
 * A tiny HTTP mock server for the conformance cases. It runs as its own process, because the SDK under test blocks
 * while it waits for an answer.
 *
 * It listens on 127.0.0.1 on a free port and prints `{"port": N}` as its first line. After that it takes one JSON
 * command per line on stdin and answers each with one JSON line on stdout:
 *
 *   {"cmd": "arm", "request": {...}|null, "response": {...}|null}   -> {"ok": true}
 *   {"cmd": "finish", "expected": N}                                -> {"count": N, "mismatches": [...]}
 *
 * `finish` waits until the server has seen `expected` requests (or a bounded time has passed), so a case whose
 * client gave up early (a timeout, a reset) never races the server.
 */

declare(strict_types=1);

const HANG_SECONDS = 5.0;

$listener = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
if ($listener === false) {
    fwrite(STDERR, "mock server: cannot listen: $error\n");
    exit(1);
}
$port = (int) substr((string) strrchr((string) stream_socket_get_name($listener, false), ':'), 1);
fwrite(STDOUT, json_encode(['port' => $port]) . "\n");
fflush(STDOUT);

/** @var object|null $armed */
$armed = null;
$count = 0;
/** @var list<string> $mismatches */
$mismatches = [];
/** @var array<int, array{socket: resource, buffer: string}> $connections */
$connections = [];
/** @var list<resource> $held */
$held = [];
$commands = '';
/** @var array{expected: int, deadline: float}|null $pending */
$pending = null;

function same(mixed $actual, mixed $expected): bool
{
    if ($expected instanceof stdClass) {
        if (!$actual instanceof stdClass) {
            return false;
        }
        $a = (array) $actual;
        $e = (array) $expected;
        if (count($a) !== count($e)) {
            return false;
        }
        foreach ($e as $key => $value) {
            if (!array_key_exists($key, $a) || !same($a[$key], $value)) {
                return false;
            }
        }

        return true;
    }
    if (is_array($expected)) {
        if (!is_array($actual) || count($actual) !== count($expected)) {
            return false;
        }
        foreach ($expected as $index => $value) {
            if (!array_key_exists($index, $actual) || !same($actual[$index], $value)) {
                return false;
            }
        }

        return true;
    }
    if (is_int($expected) || is_float($expected)) {
        return (is_int($actual) || is_float($actual)) && $actual == $expected;
    }

    return $actual === $expected;
}

/**
 * @param array<string, string> $headers
 */
function mismatchReason(object $expected, string $method, string $target, array $headers, string $body): ?string
{
    if ($method !== $expected->method) {
        return "method $method != {$expected->method}";
    }
    $rawPath = $target;
    $rawQuery = '';
    if (($mark = strpos($target, '?')) !== false) {
        $rawPath = substr($target, 0, $mark);
        $rawQuery = substr($target, $mark + 1);
    }
    if ($rawPath !== '/v1' . $expected->path) {
        return "path $rawPath != /v1{$expected->path}";
    }

    $query = [];
    if ($rawQuery !== '') {
        foreach (explode('&', $rawQuery) as $pair) {
            $parts = explode('=', $pair, 2);
            $name = urldecode($parts[0]);
            if (array_key_exists($name, $query)) {
                return "duplicate query parameter $name in $rawQuery";
            }
            $query[$name] = urldecode($parts[1] ?? '');
        }
    }
    $wanted = (array) ($expected->query ?? new stdClass());
    $matches = (array) ($expected->queryMatches ?? new stdClass());
    $names = array_merge(array_map('strval', array_keys($wanted)), array_map('strval', array_keys($matches)));
    $seen = array_map('strval', array_keys($query));
    sort($names);
    sort($seen);
    if ($names !== $seen) {
        return 'query keys [' . implode(',', $seen) . '] != [' . implode(',', $names) . ']';
    }
    foreach ($wanted as $name => $value) {
        if ($query[$name] !== $value) {
            return "query $name={$query[$name]} != $value";
        }
    }
    foreach ($matches as $name => $pattern) {
        if (preg_match('~' . $pattern . '~', $query[$name]) !== 1) {
            return "query $name={$query[$name]} does not match $pattern";
        }
    }

    foreach ((array) ($expected->headers ?? new stdClass()) as $name => $value) {
        $got = $headers[strtolower((string) $name)] ?? null;
        if (strtolower((string) $name) === 'content-type' && $got !== null) {
            $got = trim(explode(';', $got)[0]);
        }
        if ($got !== $value) {
            return "header $name=" . var_export($got, true) . ' != ' . $value;
        }
    }
    foreach ((array) ($expected->headersMatch ?? new stdClass()) as $name => $pattern) {
        $got = $headers[strtolower((string) $name)] ?? null;
        if ($got === null || preg_match('~' . $pattern . '~', $got) !== 1) {
            return "header $name=" . var_export($got, true) . " does not match $pattern";
        }
    }

    if (property_exists($expected, 'body')) {
        try {
            $parsed = json_decode($body, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return 'body is not JSON: ' . $body;
        }
        if (!same($parsed, $expected->body)) {
            return 'body ' . $body . ' != ' . json_encode($expected->body);
        }
    } else {
        if ($body !== '') {
            return 'unexpected body ' . $body;
        }
        if (isset($headers['content-type'])) {
            return 'a request without a body sent a content-type';
        }
    }

    return null;
}

/**
 * @param resource $socket
 */
function reply($socket, int $status, array $headers, string $payload): void
{
    $head = "HTTP/1.1 $status Mock\r\n";
    foreach ($headers as $name => $value) {
        $head .= "$name: $value\r\n";
    }
    $head .= 'Content-Length: ' . strlen($payload) . "\r\nConnection: close\r\n\r\n";
    fwrite($socket, $head . $payload);
}

while (true) {
    $read = [$listener, STDIN];
    foreach ($connections as $connection) {
        $read[] = $connection['socket'];
    }
    $write = $except = null;
    $wait = null;
    if ($pending !== null) {
        $wait = max(0.0, $pending['deadline'] - microtime(true));
    }
    $ready = @stream_select($read, $write, $except, $wait === null ? null : (int) $wait, $wait === null ? 0 : (int) (($wait - floor($wait)) * 1_000_000));

    foreach ($read ?: [] as $stream) {
        if ($stream === $listener) {
            $socket = stream_socket_accept($listener, 0);
            if ($socket !== false) {
                $connections[(int) $socket] = ['socket' => $socket, 'buffer' => ''];
            }
        } elseif ($stream === STDIN) {
            $chunk = fread(STDIN, 65536);
            if ($chunk === '' || $chunk === false) {
                exit(0);
            }
            $commands .= $chunk;
            while (($newline = strpos($commands, "\n")) !== false) {
                $line = substr($commands, 0, $newline);
                $commands = substr($commands, $newline + 1);
                $command = json_decode($line, false, 512, JSON_THROW_ON_ERROR);
                if ($command->cmd === 'arm') {
                    $armed = $command;
                    $count = 0;
                    $mismatches = [];
                    $pending = null;
                    fwrite(STDOUT, "{\"ok\":true}\n");
                    fflush(STDOUT);
                } elseif ($command->cmd === 'finish') {
                    $pending = ['expected' => (int) $command->expected, 'deadline' => microtime(true) + 5.0];
                } elseif ($command->cmd === 'stop') {
                    exit(0);
                }
            }
        } else {
            $id = (int) $stream;
            $chunk = fread($stream, 65536);
            if ($chunk === '' || $chunk === false) {
                fclose($stream);
                unset($connections[$id]);
                continue;
            }
            $connections[$id]['buffer'] .= $chunk;
            $buffer = $connections[$id]['buffer'];
            $end = strpos($buffer, "\r\n\r\n");
            if ($end === false) {
                continue;
            }
            $lines = explode("\r\n", substr($buffer, 0, $end));
            $requestLine = explode(' ', (string) array_shift($lines));
            $headers = [];
            foreach ($lines as $headerLine) {
                $colon = strpos($headerLine, ':');
                if ($colon !== false) {
                    $headers[strtolower(trim(substr($headerLine, 0, $colon)))] = trim(substr($headerLine, $colon + 1));
                }
            }
            $length = (int) ($headers['content-length'] ?? 0);
            $body = substr($buffer, $end + 4);
            if (strlen($body) < $length) {
                continue;
            }
            unset($connections[$id]);
            $count++;

            $reason = 'no case is armed';
            if ($armed !== null) {
                $reason = $armed->request === null
                    ? 'this case expects no request'
                    : mismatchReason($armed->request, $requestLine[0], $requestLine[1] ?? '', $headers, $body);
            }
            if ($reason !== null) {
                $mismatches[] = $reason;
                reply($stream, 599, [], json_encode(['mismatch' => $reason], JSON_THROW_ON_ERROR));
                fclose($stream);
                continue;
            }
            $response = $armed->response ?? null;
            $behavior = $response->behavior ?? null;
            if ($behavior === 'hang') {
                $held[] = $stream;
            } elseif ($behavior === 'closeConnection') {
                fclose($stream);
            } else {
                if (property_exists($response, 'body')) {
                    $payload = json_encode($response->body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                } elseif (property_exists($response, 'bodyText')) {
                    $payload = $response->bodyText;
                } else {
                    $payload = (string) base64_decode($response->bodyBase64, true);
                }
                reply($stream, $response->status, (array) ($response->headers ?? new stdClass()), $payload);
                fclose($stream);
            }
        }
    }

    if ($pending !== null && ($count >= $pending['expected'] || microtime(true) >= $pending['deadline'])) {
        foreach ($held as $socket) {
            fclose($socket);
        }
        $held = [];
        fwrite(STDOUT, json_encode(['count' => $count, 'mismatches' => $mismatches], JSON_THROW_ON_ERROR) . "\n");
        fflush(STDOUT);
        $pending = null;
    }
}
