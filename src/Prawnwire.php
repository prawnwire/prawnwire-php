<?php

declare(strict_types=1);

namespace Prawnwire;

use Prawnwire\Http\Transport;

/**
 * The entry point of the package.
 *
 * ```php
 * $prawnwire = Prawnwire\Prawnwire::client('pw_live_...');
 * $prawnwire->emails->send(['from' => 'ada@example.com', 'to' => 'grace@example.org', 'text' => 'Hi']);
 * ```
 */
final class Prawnwire
{
    private function __construct()
    {
    }

    /**
     * Builds a client. See {@see Client::__construct()} for the arguments.
     */
    public static function client(
        #[\SensitiveParameter]
        ?string $apiKey = null,
        ?string $baseUrl = null,
        float $timeout = 30.0,
        ?Transport $transport = null,
    ): Client {
        return new Client($apiKey, $baseUrl, $timeout, $transport);
    }
}
