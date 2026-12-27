<?php

declare(strict_types=1);

namespace Prawnwire\Internal;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use JsonException;
use LogicException;
use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Http\Request;
use Prawnwire\Http\Response;
use Prawnwire\Http\Transport;
use Prawnwire\Version;
use TypeError;
use UnexpectedValueException;

/**
 * The part of a round trip every operation shares: the request, the error and the decoding. It holds the API key,
 * so a dump of it leaves the key out and it cannot be serialized.
 */
final class Api
{
    public const DEFAULT_BASE_URL = 'https://api.prawnwire.com/v1';
    public const USER_AGENT = 'prawnwire-php/' . Version::VERSION;

    public function __construct(
        #[\SensitiveParameter]
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly int $timeoutMs,
        private readonly Transport $transport,
    ) {
    }

    /** One path segment: every byte but `A-Z a-z 0-9 - _ . ~` becomes `%XX`. */
    public static function segment(string $value): string
    {
        return rawurlencode($value);
    }

    /**
     * Runs one operation and turns the decoded answer into its result with `$shape`.
     *
     * @template T
     * @param array<string, string> $query
     * @param callable(mixed): T $shape
     * @param array<string, string> $headers sent besides the standard ones
     * @return T
     * @throws PrawnwireException
     */
    public function call(string $method, string $path, array $query, mixed $body, callable $shape, array $headers = []): mixed
    {
        $response = $this->exchange($method, $path, $query, $body, 'application/json', $headers);
        try {
            $wire = json_decode($response->body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new PrawnwireException('The API answered with a body that is not valid JSON.', $response->status, 'invalid_response', null, $exception);
        }
        try {
            return $shape($wire);
        } catch (UnexpectedValueException | TypeError $exception) {
            throw new PrawnwireException('The API answered with a body of an unexpected shape.', $response->status, 'invalid_response', null, $exception);
        }
    }

    /**
     * Downloads a binary answer: the bytes, with the content type and the file name the API sent (null when absent).
     *
     * @return array{content: string, contentType: string|null, filename: string|null}
     * @throws PrawnwireException
     */
    public function download(string $path): array
    {
        $response = $this->exchange('GET', $path, [], null, '*/*', []);

        return [
            'content' => $response->body,
            'contentType' => $response->header('content-type'),
            'filename' => self::filename($response->header('content-disposition')),
        ];
    }

    /**
     * @param array<string, string> $query
     * @param array<string, string> $extraHeaders
     * @throws PrawnwireException
     */
    private function exchange(string $method, string $path, array $query, mixed $body, string $accept, array $extraHeaders): Response
    {
        $url = $this->baseUrl . $path;
        if ($query !== []) {
            $pairs = [];
            foreach ($query as $name => $value) {
                $pairs[] = rawurlencode($name) . '=' . rawurlencode($value);
            }
            $url .= '?' . implode('&', $pairs);
        }
        $headers = [
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Accept' => $accept,
            'User-Agent' => self::USER_AGENT,
        ] + $extraHeaders;
        $json = null;
        if ($body !== null) {
            $headers['Content-Type'] = 'application/json';
            try {
                $json = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new InvalidArgumentException('The request cannot be written as JSON (is every string valid UTF-8?): ' . $exception->getMessage(), 0, $exception);
            }
        }

        $response = $this->transport->send(new Request($method, $url, $headers, $json, $this->timeoutMs));
        if ($response->status < 200 || $response->status > 299) {
            throw self::failure($response);
        }

        return $response;
    }

    /** The error for a non-2xx answer: `{ErrorCode, Message}`, `{error: {code, message}}`, or neither. */
    private static function failure(Response $response): PrawnwireException
    {
        $code = 'http_error';
        $message = sprintf('Request failed with status %d.', $response->status);
        try {
            $body = json_decode($response->body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $body = null;
        }
        if (is_array($body)) {
            $errorCode = $body['ErrorCode'] ?? null;
            $error = $body['error'] ?? null;
            if (is_int($errorCode) || is_float($errorCode)) {
                $code = (int) $errorCode;
                if (is_string($body['Message'] ?? null)) {
                    $message = $body['Message'];
                }
            } elseif (is_array($error)) {
                if (is_string($error['code'] ?? null)) {
                    $code = $error['code'];
                }
                if (is_string($error['message'] ?? null)) {
                    $message = $error['message'];
                }
            }
        }

        return new PrawnwireException(
            $message,
            $response->status,
            $code,
            $response->status === 429 ? self::retryAfter($response->header('retry-after')) : null,
        );
    }

    /** Whole seconds from a `Retry-After` header: a number, or an HTTP date. Anything else is null. */
    private static function retryAfter(?string $header): ?int
    {
        if ($header === null) {
            return null;
        }
        $value = trim($header);
        if (preg_match('/\A[0-9]+\z/', $value) === 1) {
            return (int) $value;
        }
        $date = DateTimeImmutable::createFromFormat('D, d M Y H:i:s \G\M\T', $value, new DateTimeZone('UTC'));
        if ($date === false) {
            return null;
        }

        return max(0, (int) ceil($date->getTimestamp() - microtime(true)));
    }

    private static function filename(?string $disposition): ?string
    {
        if ($disposition === null) {
            return null;
        }
        if (preg_match("/filename\\*\\s*=\\s*UTF-8''([^;]+)/i", $disposition, $star) === 1) {
            return rawurldecode(trim($star[1]));
        }
        if (preg_match('/(?<![*\w])filename\s*=\s*"([^"]*)"/i', $disposition, $quoted) === 1) {
            return $quoted[1];
        }

        return null;
    }

    /**
     * Never the API key.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return ['baseUrl' => $this->baseUrl, 'timeoutMs' => $this->timeoutMs, 'apiKey' => '[redacted]'];
    }

    public function __serialize(): array
    {
        throw new LogicException('A Prawnwire client holds an API key and cannot be serialized.');
    }
}
