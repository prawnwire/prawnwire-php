<?php

declare(strict_types=1);

namespace Prawnwire\Tests;

use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;
use Prawnwire\Client;
use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Http\Request;
use Prawnwire\Http\Response;
use Prawnwire\Http\Transport;
use Prawnwire\Internal\Api;
use Prawnwire\Prawnwire;
use Prawnwire\Tests\Support\FakeTransport;
use Prawnwire\Version;
use Prawnwire\Webhook;
use ReflectionMethod;
use RuntimeException;

/**
 * What the shared cases do not cover: the client's own surface, with no server.
 */
final class ClientTest extends TestCase
{
    private const KEY = 'pw_live_abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQ';

    protected function setUp(): void
    {
        putenv('PRAWNWIRE_API_KEY');
    }

    public function testTheApiKeyIsNeverPartOfADumpOrASerialization(): void
    {
        $client = Prawnwire::client(self::KEY);
        $request = new Request('GET', 'https://example.com/v1/me', ['Authorization' => 'Bearer ' . self::KEY], null, 0);

        ob_start();
        var_dump($client, $request);
        print_r($client);
        print_r($request);
        $dumped = (string) ob_get_clean();

        self::assertStringNotContainsString(self::KEY, $dumped);
        self::assertStringNotContainsString(self::KEY, (string) json_encode($client));
        $this->expectException(LogicException::class);
        serialize($client);
    }

    public function testTheApiKeyIsNeverInAnExceptionOrItsTrace(): void
    {
        $transport = new class () implements Transport {
            public function send(Request $request): Response
            {
                throw new RuntimeException('The transport failed.');
            }
        };
        $client = Prawnwire::client(self::KEY, transport: $transport);

        try {
            $client->me();
            self::fail('The transport exception should pass through.');
        } catch (RuntimeException $exception) {
            self::assertStringNotContainsString(self::KEY, (string) $exception);
        }
    }

    public function testEveryEntryPointThatTakesTheKeyMarksItSensitive(): void
    {
        $methods = [
            new ReflectionMethod(Prawnwire::class, 'client'),
            new ReflectionMethod(Client::class, '__construct'),
            new ReflectionMethod(Api::class, '__construct'),
            new ReflectionMethod(Webhook::class, 'verifySignature'),
        ];
        foreach ($methods as $method) {
            $marked = array_filter(
                $method->getParameters(),
                static fn ($parameter): bool => $parameter->getAttributes('SensitiveParameter') !== [],
            );
            self::assertCount(1, $marked, $method->class . '::' . $method->name);
        }
    }

    public function testRequestsCarryTheKeyTheAgentAndAnEncodedPath(): void
    {
        $transport = new FakeTransport(200, '{"data":[]}');
        $client = Prawnwire::client(' ' . self::KEY . ' ', baseUrl: 'https://example.com/v1///', transport: $transport);

        $client->agentMailboxes->messages->list('walk-3+x@example.com', ['limit' => 5]);

        $request = $transport->requests[0];
        self::assertSame('https://example.com/v1/agent-mailboxes/walk-3%2Bx%40example.com/messages?limit=5', $request->url);
        self::assertSame('Bearer ' . self::KEY, $request->headers['Authorization']);
        self::assertSame('prawnwire-php/' . Version::VERSION, $request->headers['User-Agent']);
        self::assertSame(30000, $request->timeoutMs);
    }

    public function testRetryAfterReadsSecondsAndHttpDates(): void
    {
        $retryAfter = static function (string $header): ?int {
            $client = Prawnwire::client(self::KEY, transport: new FakeTransport(429, '{}', ['retry-after' => $header]));
            try {
                $client->me();
            } catch (PrawnwireException $exception) {
                return $exception->retryAfter;
            }
            self::fail('A 429 should throw.');
        };

        self::assertSame(12, $retryAfter(' 12 '));
        self::assertNull($retryAfter('-5'));
        self::assertNull($retryAfter('tomorrow'));
        self::assertSame(0, $retryAfter('Wed, 21 Oct 2015 07:28:00 GMT'));
        $future = $retryAfter(gmdate('D, d M Y H:i:s \G\M\T', time() + 120));
        self::assertNotNull($future);
        self::assertGreaterThanOrEqual(118, $future);
        self::assertLessThanOrEqual(121, $future);
    }

    public function testASuccessOfAnUnexpectedShapeIsInvalidResponse(): void
    {
        $client = Prawnwire::client(self::KEY, transport: new FakeTransport(200, '{"x":1}'));

        try {
            $client->domains->list();
            self::fail('The shape is wrong, so this should throw.');
        } catch (PrawnwireException $exception) {
            self::assertSame(200, $exception->status);
            self::assertSame('invalid_response', $exception->errorCode);
        }
    }

    public function testAnEmptyMetadataMapIsSentAsAnObject(): void
    {
        $transport = new FakeTransport(200, '{"To":"b@example.com","SubmittedAt":"x","MessageID":"y","ErrorCode":0,"Message":"OK"}');
        $client = Prawnwire::client(self::KEY, transport: $transport);

        $client->emails->send(['from' => 'a@example.com', 'to' => ['b@example.com'], 'text' => 'Hi', 'metadata' => []]);

        self::assertSame('{"From":"a@example.com","To":"b@example.com","TextBody":"Hi","Metadata":{}}', $transport->requests[0]->body);
    }

    public function testAWrongCallFailsBeforeAnyRequest(): void
    {
        $transport = new FakeTransport();
        $client = Prawnwire::client(self::KEY, transport: $transport);
        $wrong = [
            ['from' => 'a@example.com', 'to' => 'b@example.com', 'reply_to' => 'c@example.com'],
            ['from' => 'a@example.com'],
            ['from' => 'a@example.com', 'to' => 'b@example.com', 'text' => "bad \xff bytes"],
            ['from' => 'a@example.com', 'to' => 'b@example.com', 'attachments' => [['filename' => 'a.txt']]],
        ];

        foreach ($wrong as $message) {
            try {
                $client->emails->send($message);
                self::fail('This call should have been refused.');
            } catch (InvalidArgumentException) {
                // Expected: a mistake in the caller's code, not a PrawnwireException.
            }
        }
        self::assertSame([], $transport->requests);
    }
}
