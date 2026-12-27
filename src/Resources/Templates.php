<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Your own templates, for sending with {@see Emails::sendWithTemplate()}. Needs the `templates` scope.
 */
final class Templates
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * List templates.
     *
     * Options: `count`, `offset`, `templateType`.
     *
     * @param array<string, mixed> $params
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function list(array $params = []): array
    {
        $query = Input::query(Input::check('templates.list', $params, ['count', 'offset', 'templateType'], []), ['count' => 'Count', 'offset' => 'Offset', 'templateType' => 'TemplateType']);
        return $this->api->call('GET', '/templates', $query, null, Wire::generic(...));
    }

    /**
     * Create a template.
     *
     * Options: `name`, `alias`, `subject`, `htmlBody`, `textBody`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function create(array $input = []): array
    {
        $checked = Input::check('templates.create', $input, ['name', 'alias', 'subject', 'htmlBody', 'textBody'], [], ['alias']);
        $body = Input::pick($checked, ['name' => 'Name', 'alias' => 'Alias', 'subject' => 'Subject', 'htmlBody' => 'HtmlBody', 'textBody' => 'TextBody']);
        return $this->api->call('POST', '/templates', [], Input::object($body), Wire::generic(...));
    }

    /**
     * Validate template content.
     *
     * Options: `subject`, `htmlBody`, `textBody`, `testRenderModel`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function validate(array $input = []): array
    {
        $checked = Input::check('templates.validate', $input, ['subject', 'htmlBody', 'textBody', 'testRenderModel'], [], []);
        $body = Input::pick($checked, ['subject' => 'Subject', 'htmlBody' => 'HtmlBody', 'textBody' => 'TextBody', 'testRenderModel' => 'TestRenderModel']);
        return $this->api->call('POST', '/templates/validate', [], Input::object($body), Wire::generic(...));
    }

    /**
     * Counts for a template.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function stats(string $templateIdOrAlias): array
    {
        return $this->api->call('GET', '/templates/' . Api::segment($templateIdOrAlias) . '/stats', [], null, Wire::generic(...));
    }

    /**
     * Get a template.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function get(string $templateIdOrAlias): array
    {
        return $this->api->call('GET', '/templates/' . Api::segment($templateIdOrAlias), [], null, Wire::generic(...));
    }

    /**
     * Edit a template.
     *
     * Options: `name`, `alias`, `subject`, `htmlBody`, `textBody`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function edit(string $templateIdOrAlias, array $input = []): array
    {
        $checked = Input::check('templates.edit', $input, ['name', 'alias', 'subject', 'htmlBody', 'textBody'], [], ['alias']);
        $body = Input::pick($checked, ['name' => 'Name', 'alias' => 'Alias', 'subject' => 'Subject', 'htmlBody' => 'HtmlBody', 'textBody' => 'TextBody']);
        return $this->api->call('PUT', '/templates/' . Api::segment($templateIdOrAlias), [], Input::object($body), Wire::generic(...));
    }

    /**
     * Delete a template.
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function delete(string $templateIdOrAlias): array
    {
        return $this->api->call('DELETE', '/templates/' . Api::segment($templateIdOrAlias), [], null, Wire::generic(...));
    }
}
