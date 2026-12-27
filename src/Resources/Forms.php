<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Signup forms.
 */
final class Forms
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * Signup forms, each with its address.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function list(): array
    {
        return $this->api->call('GET', '/forms', [], null, Wire::generic(...));
    }

    /**
     * Create a signup form.
     *
     * Options: `listId` (required), `formSlug` (required), `fields`, `allowedOrigins`, `confirmationSubject` (required), `title`, `extraListIds`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function create(array $input): array
    {
        $checked = Input::check('forms.create', $input, ['listId', 'formSlug', 'fields', 'allowedOrigins', 'confirmationSubject', 'title', 'extraListIds'], ['listId', 'formSlug', 'confirmationSubject'], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/forms', [], Input::object($body), Wire::generic(...));
    }

    /**
     * Change a signup form.
     *
     * Options: `fields`, `allowedOrigins`, `confirmationSubject`, `title`, `extraListIds`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function update(string $formId, array $input = []): array
    {
        $checked = Input::check('forms.update', $input, ['fields', 'allowedOrigins', 'confirmationSubject', 'title', 'extraListIds'], [], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('PATCH', '/forms/' . Api::segment($formId), [], Input::object($body), Wire::generic(...));
    }

    /**
     * Delete a signup form.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function delete(string $formId): array
    {
        return $this->api->call('DELETE', '/forms/' . Api::segment($formId), [], null, Wire::generic(...));
    }
}
