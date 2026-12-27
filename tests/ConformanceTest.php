<?php

declare(strict_types=1);

namespace Prawnwire\Tests;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prawnwire\Client;
use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Prawnwire;
use Prawnwire\Tests\Support\Cast;
use Prawnwire\Tests\Support\MockServer;

/**
 * Runs every case of cases.json (the shared conformance suite) against a real local HTTP server.
 */
final class ConformanceTest extends TestCase
{
    /**
     * The shared missing-key message names the Node constructor (`new Prawnwire(apiKey)`). This SDK words it its own way.
     */
    private const OWN_MESSAGES = [
        'No API key. Pass one to new Prawnwire(apiKey) or set the PRAWNWIRE_API_KEY environment variable.'
            => 'No API key. Pass one to Prawnwire::client($apiKey) or set the PRAWNWIRE_API_KEY environment variable.',
    ];

    /**
     * Each operation: the input keys passed as positional arguments, then how the rest of the input is passed:
     * 'rest' (everything left, as one array), a key name (that member of the input), 'optional:<key>' (that member, or
     * an empty array), or null (nothing more).
     */
    private const OPERATIONS = [
        'me' => [[], null],
        'domains.list' => [[], null],
        'members.list' => [[], null],
        'plans.list' => [[], null],
        'lists.list' => [[], null],
        'fields.list' => [[], null],
        'tags.list' => [[], null],
        'emails.send' => [[], 'rest'],
        'emails.sendBatch' => [['messages'], null],
        'emails.list' => [[], 'rest'],
        'emails.get' => [['id'], null],
        'suppressions.list' => [[], 'rest'],
        'suppressions.create' => [['addresses'], null],
        'suppressions.delete' => [['addresses'], null],
        'contacts.upsert' => [[], 'rest'],
        'contacts.list' => [[], 'rest'],
        'contacts.recent' => [[], 'rest'],
        'contacts.get' => [['contactId'], null],
        'contacts.addTag' => [['email', 'tag'], null],
        'contacts.removeTag' => [['email', 'tag'], null],
        'hooks.create' => [[], 'rest'],
        'hooks.delete' => [['hookId'], null],
        'agentMailboxes.create' => [[], 'rest'],
        'agentMailboxes.list' => [[], 'rest'],
        'agentMailboxes.get' => [['address'], null],
        'agentMailboxes.update' => [['address'], 'changes'],
        'agentMailboxes.delete' => [['address'], null],
        'agentMailboxes.createKey' => [['address'], 'optional:options'],
        'agentMailboxes.getPolicy' => [['address'], null],
        'agentMailboxes.updatePolicy' => [['address'], 'changes'],
        'agentMailboxes.replaceRules' => [['address'], 'rules'],
        'agentMailboxes.messages.list' => [['address'], 'rest'],
        'agentMailboxes.messages.get' => [['address', 'id'], null],
        'agentMailboxes.messages.send' => [['address'], 'rest'],
        'agentMailboxes.messages.downloadAttachment' => [['address', 'id', 'attachmentId'], null],
        'agentMailboxes.messages.move' => [['address', 'id', 'folder'], null],
        'agentMailboxes.messages.setLabels' => [['address', 'id'], 'changes'],
        'agentMailboxes.threads.list' => [['address'], 'rest'],
        'agentMailboxes.threads.get' => [['address', 'threadId'], null],
        'agentWebhooks.create' => [[], 'rest'],
        'agentWebhooks.list' => [[], null],
        'agentWebhooks.get' => [['id'], null],
        'agentWebhooks.delete' => [['id'], null],
        'agentWebhooks.deliveries' => [['id'], 'rest'],
        'agentWebhooks.test' => [['id'], null],
        'agentWebhooks.resend' => [['id', 'deliveryId'], null],
        'emails.sendWithTemplate' => [[], 'rest'],
        'emails.sendBatchWithTemplates' => [['messages'], null],
        'templates.list' => [[], 'rest'],
        'templates.create' => [[], 'rest'],
        'templates.validate' => [[], 'rest'],
        'templates.stats' => [['templateIdOrAlias'], null],
        'templates.get' => [['templateIdOrAlias'], null],
        'templates.edit' => [['templateIdOrAlias'], 'rest'],
        'templates.delete' => [['templateIdOrAlias'], null],
        'suppressions.settings' => [['stream'], null],
        'suppressions.updateSettings' => [['stream'], 'rest'],
        'contacts.batch' => [['contacts'], null],
        'contacts.delete' => [[], 'rest'],
        'contacts.suppression' => [[], 'rest'],
        'contacts.suppressionRemove' => [[], 'rest'],
        'events.send' => [[], 'rest'],
        'events.batch' => [['events'], null],
        'events.names' => [[], null],
        'events.declare' => [[], 'rest'],
        'lists.create' => [[], 'rest'],
        'fields.create' => [[], 'rest'],
        'fields.delete' => [['key'], null],
        'sendingAddresses.list' => [[], null],
        'campaigns.list' => [[], 'rest'],
        'campaigns.create' => [[], 'rest'],
        'campaigns.get' => [['campaignId'], null],
        'campaigns.update' => [['campaignId'], 'rest'],
        'campaigns.duplicate' => [['campaignId'], null],
        'campaigns.submit' => [['campaignId'], 'rest'],
        'campaigns.schedule' => [['campaignId'], 'rest'],
        'campaigns.pause' => [['campaignId'], null],
        'campaigns.resume' => [['campaignId'], null],
        'campaigns.cancel' => [['campaignId'], null],
        'campaigns.report' => [['campaignId'], null],
        'flows.list' => [[], 'rest'],
        'flows.create' => [[], 'rest'],
        'flows.get' => [['flowId'], null],
        'flows.update' => [['flowId'], 'rest'],
        'flows.duplicate' => [['flowId'], null],
        'flows.turnOn' => [['flowId'], null],
        'flows.turnOff' => [['flowId'], null],
        'flows.pause' => [['flowId'], null],
        'flows.resume' => [['flowId'], null],
        'flows.stop' => [['flowId'], null],
        'flows.backfill' => [['flowId'], 'rest'],
        'flows.report' => [['flowId'], null],
        'lists.get' => [['listId'], null],
        'lists.update' => [['listId'], 'rest'],
        'lists.delete' => [['listId'], null],
        'segments.list' => [[], 'rest'],
        'segments.create' => [[], 'rest'],
        'segments.count' => [[], 'rest'],
        'segments.update' => [['segmentId'], 'rest'],
        'segments.delete' => [['segmentId'], null],
        'forms.list' => [[], null],
        'forms.create' => [[], 'rest'],
        'forms.update' => [['formId'], 'rest'],
        'forms.delete' => [['formId'], null],
        'goals.list' => [[], null],
        'goals.create' => [[], 'rest'],
        'goals.update' => [['goalId'], 'rest'],
        'goals.delete' => [['goalId'], null],
        'folders.list' => [[], 'rest'],
        'folders.create' => [[], 'rest'],
        'folders.rename' => [['folderId'], 'rest'],
        'folders.delete' => [['folderId'], null],
        'folders.move' => [[], 'rest'],
        'campaigns.attachGoal' => [['campaignId'], 'rest'],
        'newsletters.render' => [[], 'rest'],
        'newsletters.check' => [[], 'rest'],
        'newsletters.test' => [[], 'rest'],
        'themes.list' => [[], null],
        'themes.create' => [[], 'rest'],
        'themes.update' => [['themeId'], 'rest'],
        'themes.delete' => [['themeId'], null],
        'themes.setDefault' => [['themeId'], null],
        'components.list' => [[], 'rest'],
        'components.create' => [[], 'rest'],
        'components.get' => [['componentId'], null],
        'components.update' => [['componentId'], 'rest'],
        'components.delete' => [['componentId'], null],
        'footers.list' => [[], null],
        'footers.create' => [[], 'rest'],
        'footers.update' => [['footerId'], 'rest'],
        'footers.delete' => [['footerId'], null],
        'footers.setDefault' => [['footerId'], null],
        'lists.setFooter' => [['listId'], 'rest'],
        'assets.list' => [[], 'rest'],
        'assets.upload' => [[], 'rest'],
        'assets.update' => [['assetId'], 'rest'],
        'assets.delete' => [['assetId'], null],
    ];

    private static MockServer $mock;

    /** @var array<string, true> */
    private static array $executed = [];

    public static function setUpBeforeClass(): void
    {
        self::$mock = MockServer::start();
    }

    public static function tearDownAfterClass(): void
    {
        self::$mock->stop();
    }

    protected function setUp(): void
    {
        putenv('PRAWNWIRE_API_KEY');
    }

    protected function tearDown(): void
    {
        putenv('PRAWNWIRE_API_KEY');
    }

    /**
     * @return list<array<mixed>>
     */
    private static function cases(): array
    {
        $cases = [];
        foreach (Cast::array(Cast::jsonFile(__DIR__ . '/cases.json')['cases'] ?? null) as $case) {
            $cases[] = Cast::array($case);
        }

        return $cases;
    }

    /**
     * The cases with objects (not arrays) for JSON objects, so the mock can tell `{}` from `[]`.
     *
     * @return array<string, object>
     */
    private static function rawCases(): array
    {
        $json = file_get_contents(__DIR__ . '/cases.json');
        self::assertIsString($json);
        $file = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        self::assertIsObject($file);
        $cases = [];
        foreach (Cast::array(Cast::property($file, 'cases')) as $case) {
            self::assertIsObject($case);
            $cases[Cast::string(Cast::property($case, 'id'))] = $case;
        }

        return $cases;
    }

    /**
     * @return iterable<string, array{array<mixed>}>
     */
    public static function caseProvider(): iterable
    {
        foreach (self::cases() as $case) {
            yield Cast::string($case['id']) => [$case];
        }
    }

    /**
     * @param array<mixed> $case
     */
    #[DataProvider('caseProvider')]
    public function testCase(array $case): void
    {
        $id = Cast::string($case['id']);
        $description = Cast::string($case['description']);
        $raw = self::rawCases()[$id];
        $client = Cast::array($case['client'] ?? []);
        foreach (Cast::array($client['env'] ?? []) as $name => $value) {
            putenv($name . '=' . Cast::string($value));
        }
        $request = Cast::property($raw, 'request');
        $response = Cast::property($raw, 'response');
        self::$mock->arm(is_object($request) ? $request : null, is_object($response) ? $response : null);

        $result = null;
        $error = null;
        try {
            $result = $this->perform($case, $client);
        } catch (PrawnwireException $caught) {
            $error = $caught;
        }

        $expect = Cast::array($case['expect']);
        $defaultCount = $case['operation'] === 'client.construct' ? 0 : 1;
        $requestCount = Cast::int($expect['requestCount'] ?? $defaultCount);
        $seen = self::$mock->finish($requestCount);
        self::assertSame([], $seen['mismatches'], $description);
        self::assertSame($requestCount, $seen['count'], $description . ' (request count)');

        if (array_key_exists('error', $expect)) {
            self::assertNotNull($error, $description . ': expected an error, got ' . json_encode($result));
            $this->assertError(Cast::array($expect['error']), $error, $description);
        } else {
            self::assertNull($error, $description . ': unexpected ' . ($error?->getMessage() ?? ''));
            if ($case['operation'] === 'agentMailboxes.messages.downloadAttachment') {
                $download = Cast::array($result);
                $result = [
                    'contentBase64' => base64_encode(Cast::string($download['content'])),
                    'contentType' => $download['contentType'],
                    'filename' => $download['filename'],
                ];
            }
            self::assertTrue(array_key_exists('result', $expect), $description);
            self::assertTrue(self::same($result, $expect['result']), $description . ': ' . json_encode($result) . ' != ' . json_encode($expect['result']));
            foreach (Cast::array($expect['absentKeys'] ?? []) as $key) {
                self::assertArrayNotHasKey(Cast::string($key), Cast::array($result), $description);
            }
        }
        self::$executed[$id] = true;
    }

    public function testZzEveryCaseRan(): void
    {
        $ids = array_map(static fn (array $case): string => Cast::string($case['id']), self::cases());
        self::assertCount(count($ids), array_unique($ids));
        self::assertSame(267, count($ids), 'cases.json should hold 267 cases');
        self::assertSame(count($ids), count(self::$executed), 'executed ' . count(self::$executed) . ' of ' . count($ids) . ' cases');
        self::assertSame([], array_values(array_diff($ids, array_keys(self::$executed))));
    }

    public function testEveryOperationInTheFileHasAMethod(): void
    {
        $operations = [];
        foreach (self::cases() as $case) {
            $operations[Cast::string($case['operation'])] = true;
        }
        unset($operations['client.construct']);
        self::assertCount(count(self::OPERATIONS), $operations);
        self::assertSame([], array_values(array_diff(array_keys($operations), array_keys(self::OPERATIONS))));
        $client = new Client('pw_live_x');
        foreach (array_keys(self::OPERATIONS) as $operation) {
            $this->target($client, $operation);
        }
        $this->target($client, 'contacts.addTagByUserId');
        $this->target($client, 'contacts.removeTagByUserId');
    }

    /**
     * @param array<mixed> $case
     * @param array<mixed> $config
     */
    private function perform(array $case, array $config): mixed
    {
        $key = array_key_exists('apiKey', $config)
            ? $config['apiKey']
            : Cast::array(Cast::jsonFile(__DIR__ . '/cases.json')['constants'] ?? null)['apiKey'];
        $baseUrl = is_string($config['baseUrl'] ?? null) ? $config['baseUrl'] : '{MOCK_BASE}';
        $timeoutMs = $config['timeoutMs'] ?? null;
        $client = Prawnwire::client(
            is_string($key) ? $key : null,
            baseUrl: str_replace('{MOCK_BASE}', self::$mock->baseUrl(), $baseUrl),
            timeout: is_int($timeoutMs) ? $timeoutMs / 1000 : 30.0,
        );
        $operation = Cast::string($case['operation']);
        if ($operation === 'client.construct') {
            return null;
        }

        [$positional, $tail] = self::OPERATIONS[$operation];
        $input = Cast::array($this->toPhp($case['input']));
        if (in_array($operation, ['contacts.addTag', 'contacts.removeTag'], true) && isset($input['userId'])) {
            // A contact found by its user id has its own method.
            $operation .= 'ByUserId';
            $positional = ['userId', 'tag'];
        }
        $arguments = [];
        foreach ($positional as $name) {
            $arguments[] = $input[$name];
            unset($input[$name]);
        }
        if ($tail === 'rest') {
            $arguments[] = $input;
        } elseif ($tail !== null) {
            $name = str_starts_with($tail, 'optional:') ? substr($tail, 9) : $tail;
            $arguments[] = $input[$name] ?? [];
        }

        return $this->target($client, $operation)(...$arguments);
    }

    /**
     * The SDK method an operation name stands for: `agentMailboxes.messages.get` is `$client->agentMailboxes->messages->get()`.
     */
    private function target(Client $client, string $operation): callable
    {
        $parts = explode('.', $operation);
        $method = array_pop($parts);
        $object = $client;
        foreach ($parts as $part) {
            $object = $object->{$part};
        }
        $callable = [$object, $method];
        self::assertIsCallable($callable);

        return $callable;
    }

    /**
     * A neutral input value as PHP: real bytes (an attachment's `content` becomes `data`) and date-time objects.
     */
    private function toPhp(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        if (isset($value['$datetime']) && is_string($value['$datetime'])) {
            return new DateTimeImmutable($value['$datetime']);
        }
        $converted = [];
        foreach ($value as $key => $item) {
            if (is_array($item) && isset($item['$bytesBase64']) && is_string($item['$bytesBase64'])) {
                $bytes = base64_decode($item['$bytesBase64'], true);
                self::assertIsString($bytes);
                $converted[$key === 'content' ? 'data' : $key] = $bytes;
            } else {
                $converted[$key] = $this->toPhp($item);
            }
        }

        return $converted;
    }

    /**
     * @param array<mixed> $expected
     */
    private function assertError(array $expected, PrawnwireException $error, string $description): void
    {
        self::assertSame($expected['status'], $error->status, $description);
        // The type counts: the integer 10 is not the string "10".
        self::assertSame($expected['code'], $error->errorCode, $description);
        $text = Cast::string($expected['message']);
        $message = self::OWN_MESSAGES[$text] ?? $text;
        if (($expected['messageExact'] ?? true) === false) {
            self::assertNotSame('', $message);
            self::assertTrue(str_starts_with($error->getMessage(), $message), $description . ': ' . $error->getMessage());
        } else {
            self::assertSame($message, $error->getMessage(), $description);
        }
        self::assertSame($expected['retryAfter'], $error->retryAfter, $description);
    }

    /**
     * Deep equality as the suite means it: key order is ignored, numbers compare by value, and an empty JSON object
     * equals an empty list.
     */
    private static function same(mixed $actual, mixed $expected): bool
    {
        if (is_array($expected)) {
            if (!is_array($actual) || count($actual) !== count($expected)) {
                return false;
            }
            foreach ($expected as $key => $value) {
                if (!array_key_exists($key, $actual) || !self::same($actual[$key], $value)) {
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
}
