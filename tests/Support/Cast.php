<?php

declare(strict_types=1);

namespace Prawnwire\Tests\Support;

use PHPUnit\Framework\Assert;

/**
 * Narrows the untyped JSON of the shared cases: each helper fails the test when the value is not of the type.
 */
final class Cast
{
    private function __construct()
    {
    }

    public static function string(mixed $value): string
    {
        Assert::assertIsString($value);

        return $value;
    }

    public static function int(mixed $value): int
    {
        Assert::assertIsInt($value);

        return $value;
    }

    public static function property(object $object, string $name): mixed
    {
        return $object->{$name};
    }

    /**
     * @return array<mixed>
     */
    public static function array(mixed $value): array
    {
        Assert::assertIsArray($value);

        return $value;
    }

    /**
     * The content of a JSON file, with arrays for objects.
     *
     * @return array<mixed>
     */
    public static function jsonFile(string $path): array
    {
        $json = file_get_contents($path);
        Assert::assertIsString($json);

        return self::array(json_decode($json, true, 512, JSON_THROW_ON_ERROR));
    }
}
