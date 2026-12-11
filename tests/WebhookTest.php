<?php

declare(strict_types=1);

namespace Prawnwire\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prawnwire\Tests\Support\Cast;
use Prawnwire\Webhook;

/**
 * Every webhook signature vector of cases.json.
 */
final class WebhookTest extends TestCase
{
    /** @var array<string, true> */
    private static array $verified = [];

    /**
     * @return list<array<mixed>>
     */
    private static function vectors(): array
    {
        $vectors = [];
        foreach (Cast::array(Cast::jsonFile(__DIR__ . '/cases.json')['webhookSignatureCases'] ?? null) as $vector) {
            $vectors[] = Cast::array($vector);
        }

        return $vectors;
    }

    /**
     * @return iterable<string, array{array<mixed>}>
     */
    public static function vectorProvider(): iterable
    {
        foreach (self::vectors() as $vector) {
            yield Cast::string($vector['id']) => [$vector];
        }
    }

    /**
     * @param array<mixed> $vector
     */
    #[DataProvider('vectorProvider')]
    public function testVector(array $vector): void
    {
        $valid = Webhook::verifySignature(
            Cast::string($vector['payload']),
            Cast::string($vector['header']),
            Cast::string($vector['secret']),
            toleranceSeconds: Cast::int($vector['toleranceSeconds']),
            now: Cast::int($vector['now']),
        );
        self::assertSame($vector['valid'], $valid, Cast::string($vector['description']));
        self::$verified[Cast::string($vector['id'])] = true;
    }

    public function testZzEveryVectorRan(): void
    {
        $ids = array_map(static fn (array $vector): string => Cast::string($vector['id']), self::vectors());
        self::assertSame(19, count($ids), 'cases.json should hold 19 webhook vectors');
        self::assertCount(count($ids), array_unique($ids));
        self::assertSame(count($ids), count(self::$verified), 'verified ' . count(self::$verified) . ' of ' . count($ids) . ' vectors');
    }

    public function testBadInputIsFalseNotAnException(): void
    {
        self::assertFalse(Webhook::verifySignature('{}', '', 'whsec_x', now: 1));
        self::assertFalse(Webhook::verifySignature('{}', 't=abc,v1=zz', 'whsec_x', now: 1));
        self::assertFalse(Webhook::verifySignature('{}', 'garbage', 'whsec_x'));
    }
}
