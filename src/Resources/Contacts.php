<?php

declare(strict_types=1);

namespace Prawnwire\Resources;

use InvalidArgumentException;
use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Input;
use Prawnwire\Internal\Wire;

/**
 * Newsletter contacts.
 */
final class Contacts
{
    public function __construct(private readonly Api $api)
    {
    }

    /**
     * Creates a contact or updates the one with this email or user id: `['created' => bool, 'contact' => [...]]`.
     *
     * Options: `email`, `userId` (your own id for the contact; send one of them or both), `name`, `language`, `subscribed`
     * (`false` keeps a new contact out of the audience, or unsubscribes an existing one), `fields` (a map), `tags`,
     * `lists` (list ids) and `consentStatement` (required for a new contact). Leave `name` or `language` out to keep it;
     * pass `null` to send null.
     *
     * @param array<string, mixed> $contact
     * @return array<string, mixed>
     */
    public function upsert(array $contact): array
    {
        $input = Input::check('contacts.upsert', $contact, ['email', 'userId', 'name', 'language', 'subscribed', 'fields', 'tags', 'lists', 'consentStatement'], [], ['name', 'language']);
        if (!isset($input['email']) && !isset($input['userId'])) {
            throw new InvalidArgumentException('contacts.upsert: send "email", "userId" or both.');
        }
        $body = [];
        if (isset($input['email'])) {
            $body['email'] = Input::string($input['email'], 'email');
        }
        if (isset($input['userId'])) {
            $body['user_id'] = Input::string($input['userId'], 'userId');
        }
        foreach (['name', 'language'] as $nullable) {
            if (array_key_exists($nullable, $input)) {
                $body[$nullable] = $input[$nullable];
            }
        }
        if (isset($input['subscribed'])) {
            $body['subscribed'] = Input::bool($input['subscribed'], 'subscribed');
        }
        if (isset($input['fields'])) {
            $body['fields'] = Input::object(Input::map($input['fields'], 'fields'));
        }
        if (isset($input['tags'])) {
            $body['tags'] = Input::strings($input['tags'], 'tags');
        }
        if (isset($input['lists'])) {
            $body['lists'] = Input::strings($input['lists'], 'lists');
        }
        if (isset($input['consentStatement'])) {
            $body['consent_statement'] = Input::string($input['consentStatement'], 'consentStatement');
        }

        return $this->api->call('POST', '/contacts', [], $body, Wire::contactUpsert(...));
    }

    /**
     * `['contacts' => [...], 'total' => int|null]`; `total` is null for a lookup by `email`.
     *
     * Options: `email`, `userId`, `limit`, `offset`, `status`, `tag`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        $names = ['email' => 'email', 'userId' => 'user_id', 'limit' => 'limit', 'offset' => 'offset', 'status' => 'status', 'tag' => 'tag'];
        $query = Input::query(Input::check('contacts.list', $params, array_keys($names)), $names);

        return $this->api->call('GET', '/contacts', $query, null, Wire::contactList(...));
    }

    /**
     * The contacts that most recently had an event. Options: `event` (required), `limit`.
     *
     * @param array<string, mixed> $params
     * @return list<array<string, mixed>>
     */
    public function recent(array $params): array
    {
        $names = ['event' => 'event', 'limit' => 'limit'];
        $query = Input::query(Input::check('contacts.recent', $params, array_keys($names), ['event']), $names);

        return $this->api->call('GET', '/contacts/recent', $query, null, Wire::rows(...));
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $contactId): array
    {
        return $this->api->call('GET', '/contacts/' . Api::segment($contactId), [], null, Wire::row(...));
    }

    /**
     * @return array<string, mixed>
     */
    public function addTag(string $email, string $tag): array
    {
        return $this->api->call('POST', '/contacts/tags', [], ['email' => $email, 'tag' => $tag], Wire::row(...));
    }

    /**
     * Adds a tag to the contact with this user id.
     *
     * @return array<string, mixed>
     */
    public function addTagByUserId(string $userId, string $tag): array
    {
        return $this->api->call('POST', '/contacts/tags', [], ['user_id' => $userId, 'tag' => $tag], Wire::row(...));
    }

    /**
     * Removes a tag from the contact with this user id.
     *
     * @return array<string, mixed>
     */
    public function removeTagByUserId(string $userId, string $tag): array
    {
        return $this->api->call('POST', '/contacts/tags/remove', [], ['user_id' => $userId, 'tag' => $tag], Wire::row(...));
    }

    /**
     * @return array<string, mixed>
     */
    public function removeTag(string $email, string $tag): array
    {
        return $this->api->call('POST', '/contacts/tags/remove', [], ['email' => $email, 'tag' => $tag], Wire::row(...));
    }

    /**
     * Create or update up to 1,000 contacts.
     *
     * @param list<array<string, mixed>> $contacts
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function batch(array $contacts): array
    {
        return $this->api->call('POST', '/contacts/batch', [], ['contacts' => Input::wireKeys($contacts)], Wire::generic(...));
    }

    /**
     * Delete a contact.
     *
     * Options: `email`, `userId`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function delete(array $input = []): array
    {
        $checked = Input::check('contacts.delete', $input, ['email', 'userId'], [], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/contacts/delete', [], Input::object($body), Wire::generic(...));
    }

    /**
     * Whether a contact is kept from newsletter mail, and why.
     *
     * Options: `email`, `userId`.
     *
     * @param array<string, mixed> $params
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function suppression(array $params = []): array
    {
        $query = Input::query(Input::check('contacts.suppression', $params, ['email', 'userId'], []), ['email' => 'email', 'userId' => 'user_id']);
        return $this->api->call('GET', '/contacts/suppression', $query, null, Wire::generic(...));
    }

    /**
     * Subscribe a bounced contact again.
     *
     * Options: `email`, `userId`.
     *
     * @param array<string, mixed> $input
     *
     * @return array<mixed>
     * @throws PrawnwireException
     */
    public function suppressionRemove(array $input = []): array
    {
        $checked = Input::check('contacts.suppressionRemove', $input, ['email', 'userId'], [], []);
        $body = Input::wireKeys($checked);
        return $this->api->call('POST', '/contacts/suppression/remove', [], Input::object($body), Wire::generic(...));
    }
}
