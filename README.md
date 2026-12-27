# prawnwire-php

The official PHP client for the [Prawnwire](https://prawnwire.com) email API. No runtime dependency beyond `ext-curl`
and `ext-json`, PHP 8.1 and newer. Using Laravel? See [prawnwire-laravel](https://github.com/prawnwire/prawnwire-laravel#readme): it adds a
mail transport, a facade and a webhook route on top of this package.

```sh
composer require prawnwire/prawnwire-php
```

## Send an email

Create an API key in the Prawnwire console with the `email:send` scope. Send from an address on one of your verified
domains.

```php
use Prawnwire\Prawnwire;

$prawnwire = Prawnwire::client(); // reads PRAWNWIRE_API_KEY, or pass the key: Prawnwire::client('pw_live_...')

$sent = $prawnwire->emails->send([
    'from' => 'Ada <ada@example.com>',
    'to' => 'grace@example.org', // or ['grace@example.org', 'linus@example.org']
    'subject' => 'Welcome',
    'text' => 'Hi Grace, welcome aboard.',
    'html' => '<p>Hi Grace, welcome aboard.</p>',
    'tag' => 'welcome',
    'metadata' => ['plan' => 'pro'],
    'attachments' => [
        ['filename' => 'guide.pdf', 'data' => file_get_contents('guide.pdf'), 'contentType' => 'application/pdf'],
    ],
]);
echo $sent['messageId'], ' ', $sent['submittedAt'];
```

A message needs `from`, at least one `to`, and `text`, `html` or both. The other options are `cc`, `bcc`, `replyTo`,
`headers` (a map, or a list of `['name' => ..., 'value' => ...]`), `trackOpens` and `messageStream` (`"outbound"` or
`"broadcast"`). An attachment takes `content` (base64 text) or `data` (raw bytes, which the client encodes), and
optionally `contentType` and `contentId` for an inline image. Several addresses are sent comma separated, so put a
display name that contains a comma in quotes: `'"Doe, Jane" <jane@example.org>'`.

Options and results use camelCase keys, and results are plain arrays. A key the API leaves out is left out, and a
`null` is `null`. Fields the API adds later are kept, and enum-like values such as `status` are plain strings, so a
new value never breaks an old release. An empty JSON object, such as an empty `fields` map, comes back as `[]`. A
wrong call (an unknown option, a missing `from`) throws an `InvalidArgumentException` before any request is made.

The client holds no per-request state, so one instance can serve a whole process.

## Send a batch

`emails->sendBatch` sends up to 500 messages in one request and returns one entry per message, in order. A message the
API refuses does not throw; check `ok`.

```php
$results = $prawnwire->emails->sendBatch(array_map(
    fn (string $email): array => [
        'from' => 'Ada <ada@example.com>',
        'to' => $email,
        'subject' => 'Your weekly summary',
        'text' => summaryFor($email),
    ],
    $emails,
));

foreach ($results as $i => $result) {
    echo $emails[$i], ' ', $result['ok'] ? $result['messageId'] : $result['errorCode'] . ' ' . $result['message'], "\n";
}
```

## Send with a template

Write a template once, then send it with the values for each message.

```php
$prawnwire->templates->create([
    'name' => 'Receipt',
    'alias' => 'receipt',
    'subject' => 'Receipt {{receipt_id}}',
    'htmlBody' => '<p>Hi {{name}}, thanks for your order.</p>',
]);

$sent = $prawnwire->emails->sendWithTemplate([
    'from' => 'Northwind <billing@example.com>',
    'to' => 'ada@example.com',
    'templateAlias' => 'receipt', // or 'templateId' => 7
    'templateModel' => ['name' => 'Ada', 'receipt_id' => 'R-7'],
]);
echo $sent['messageId'];
```

A template message takes the options of `send` except `subject`, `html` and `text`, plus `templateId` or `templateAlias` and `templateModel`. The
keys of `templateModel` are yours and are never renamed. A value the template writes outside any section is required: leave it out and the
call throws a `PrawnwireException` with code `1120`. `sendBatchWithTemplates($messages)` sends up to 500 and returns one entry per message,
like `sendBatch`.

`templates->list()`, `get()`, `edit()`, `delete()`, `stats()` and `validate()` manage templates and need the `templates` scope.

## Other methods

| Call | Does | Key scope |
|---|---|---|
| `me()` | The organization and key you are authenticated as | none |
| `emails->list([...])` | Page of sent and queued messages: `totalCount`, `messages`. Options `count`, `offset`, `status`, `recipient`, `fromEmail`, `tag`, `subject`, `fromDate`, `toDate`, `messageStream` | `email:read` |
| `emails->get($id)` | One message with bodies and delivery `events` | `email:read` |
| `suppressions->list([...])` | Addresses the organization will not send to. Options `reason`, `origin`, `fromDate`, `toDate`, `emailAddress` | `email:read` |
| `suppressions->create($addresses)` / `suppressions->delete($addresses)` | Suppress or reactivate addresses | `email:send` |
| `domains->list()`, `members->list()`, `plans->list()` | Domains, members, public plans and prices | `domains:read`, `members:read`, none |
| `contacts->upsert([...])`, `contacts->list([...])`, `contacts->recent(['event' => ...])`, `contacts->get($id)` | Newsletter contacts | `contacts:read`, `contacts:write` (upsert) |
| `contacts->addTag($email, $tag)` / `contacts->removeTag($email, $tag)` | Tag a contact | `contacts:write` |
| `lists->list()`, `fields->list()`, `tags->list()` | Mailing lists, custom fields, tags with counts | `contacts:read` |
| `hooks->create(['event' => ..., 'targetUrl' => ...])` / `hooks->delete($id)` | Webhooks for contact events | `contacts:write` |

Date options take a `DateTimeInterface` (written as UTC ISO 8601) or a string, which is sent unchanged. In
`contacts->upsert`, leave `name` out to keep it, or pass `'name' => null` to send `null`.

## Events, audiences and campaigns

The rest of the Newsletters API has one property each on the client. Options and results use camelCase; documents you write (`blocks`,
`steps`, `criteria`, `fields`, `properties`) keep their own names. A call returns the object the API sent, without its `data` wrapper. A contact
is also found by `userId`.

| Property | Methods |
|---|---|
| `events` | `send`, `batch`, `names`, `declare` |
| `contacts` | `batch`, `delete`, `suppression`, `suppressionRemove`, `addTagByUserId`, `removeTagByUserId` |
| `lists`, `fields` | `get`, `create`, `update`, `delete`, `setFooter`; `fields->create`, `fields->delete` |
| `segments`, `forms`, `goals` | `list`, `create`, `update`, `delete`; `segments->count` |
| `folders` | `list`, `create`, `rename`, `delete`, `move` |
| `campaigns` | `list`, `create`, `get`, `update`, `duplicate`, `submit`, `schedule`, `pause`, `resume`, `cancel`, `report`, `attachGoal` |
| `flows` | `list`, `create`, `get`, `update`, `duplicate`, `turnOn`, `turnOff`, `pause`, `resume`, `stop`, `backfill`, `report` |
| `newsletters` | `render`, `check`, `test` |
| `themes`, `footers`, `components`, `assets` | `list`, `create`, `update`, `delete`, plus `setDefault`, `get` and `upload` where they apply |
| `sendingAddresses` | `list` |
| `suppressions` | `settings`, `updateSettings` |

```php
$prawnwire->events->send(['name' => 'plan_upgraded', 'userId' => 'usr_42', 'properties' => ['plan' => 'pro'], 'idempotencyKey' => 'evt-1']);
$campaign = $prawnwire->campaigns->get($campaignId);
```

## Agent mailboxes

Give an AI agent or a test runner a mailbox of its own on your verified domain. Create a key with the
`agent_mailboxes` scope in the Prawnwire console (it creates mailboxes and uses the ones it created;
`agent_mailboxes:all` uses every one in the organization). See the
[agent mailbox docs](https://docs.prawnwire.com/agents/overview/) for kept and throwaway mailboxes, limits and rules.

```php
// A throwaway mailbox for a sign-up test: it only receives, and deletes itself after an hour.
$startedAt = new DateTimeImmutable();
$mailbox = $prawnwire->agentMailboxes->create([
    'localPart' => 'walk-3',
    'domain' => 'example.com',
    'name' => 'Sign-up walk 3',
    'kind' => 'throwaway',
    'expiresIn' => 3600,
]);

// ...trigger the email to $mailbox['address'], then read what arrived:
$page = $prawnwire->agentMailboxes->messages->list($mailbox['address'], ['since' => $startedAt]);
$mail = $prawnwire->agentMailboxes->messages->get($mailbox['address'], $page['messages'][0]['id']);
print_r($mail['links']); // [['url' => ..., 'text' => ...]]

// A kept mailbox can send and answer in a thread:
$prawnwire->agentMailboxes->messages->send('support-agent@example.com', [
    'to' => 'ada@example.com',
    'text' => 'Thanks, we are looking into it.',
    'replyToMessageId' => $mail['id'], // the API's reply_to; it is not a Reply-To header
]);
```

| Call | Does |
|---|---|
| `agentMailboxes->create([...])` | Create a kept or throwaway mailbox, with a mailbox key if `mailboxKey` is given |
| `agentMailboxes->list(['limit' => ..., 'cursor' => ...])` | The mailboxes the key may use: `mailboxes`, `nextCursor` |
| `agentMailboxes->get($address)`, `->update($address, [...])`, `->delete($address)` | One mailbox, rename or re-expire, queue deletion |
| `agentMailboxes->createKey($address, ['access' => ..., 'days' => ..., 'name' => ...])` | A `pwmk_` key for hosted MCP and the `prawnwire` command |
| `agentMailboxes->getPolicy($address)`, `->updatePolicy($address, [...])`, `->replaceRules($address, [...])` | Caps, pause switch, allow and block lists |
| `agentMailboxes->messages->list($address, [...])` | Inbox and Junk, newest arrival first. Options `since`, `to`, `from`, `subject`, `limit`, `cursor` |
| `agentMailboxes->messages->get($address, $id)` | One message with `text`, `html`, `links` and `attachments` |
| `agentMailboxes->messages->send($address, [...])` | Send, or reply in a thread |
| `agentMailboxes->messages->downloadAttachment($address, $id, $attachmentId)` | `['content' => bytes, 'contentType' => ..., 'filename' => ...]` |
| `agentMailboxes->messages->move($address, $id, $folder)`, `->setLabels($address, $id, ['add' => ..., 'remove' => ...])` | Move to `inbox`, `archive`, `trash` or `junk`; add and remove labels |
| `agentMailboxes->threads->list($address, [...])`, `->get($address, $threadId)` | Conversations |
| `agentWebhooks->create(['url' => ..., 'events' => [...]])` | Add an endpoint; the `secret` is in this answer only |
| `agentWebhooks->list()`, `->get($id)`, `->delete($id)` | Read and delete endpoints |
| `agentWebhooks->deliveries($id, [...])`, `->test($id)`, `->resend($id, $deliveryId)` | The delivery log, a test event, a resend |

`create` returns a `mailboxKey` entry only when you asked for a key: the key, or `null` when it could not be made. A
moved message gets a new id; `messages->move` returns it.

## Webhooks

Prawnwire POSTs signed events to your endpoint with a `Prawnwire-Signature` header. Verify it against the raw request
body, before any JSON parsing, with the endpoint secret (`whsec_...`):

```php
use Prawnwire\Webhook;

$payload = file_get_contents('php://input');
$header = $_SERVER['HTTP_PRAWNWIRE_SIGNATURE'] ?? '';

if (!Webhook::verifySignature($payload, $header, getenv('PRAWNWIRE_WEBHOOK_SECRET'))) {
    http_response_code(400);
    exit;
}
$event = json_decode($payload, true);
// ...handle $event['type'], and answer with any 2xx within 10 seconds
http_response_code(204);
```

`Webhook::verifySignature(string $payload, string $header, string $secret, int $toleranceSeconds = 300, ?int $now = null)`
returns `true` or `false` and never throws on bad input. It rejects a signature older or newer than the tolerance, and
compares in constant time. The event `id` is stable across retries: use it to skip a delivery you already handled.

## Errors

Every API failure is a `Prawnwire\Exceptions\PrawnwireException`:

```php
use Prawnwire\Exceptions\PrawnwireException;

try {
    $prawnwire->emails->send(['from' => 'ada@example.com', 'to' => 'grace@example.org', 'text' => 'Hi']);
} catch (PrawnwireException $error) {
    echo $error->status, ' ', $error->errorCode, ' ', $error->getMessage();
    if ($error->status === 429) {
        $wait = $error->retryAfter ?? 60; // you decide whether and when to try again
    } else {
        throw $error;
    }
}
```

| Member | Meaning |
|---|---|
| `status` | HTTP status. `0` when there was no response. |
| `errorCode` | The API's string code (`"unauthorized"`, `"daily_cap"`), the Postmark error code as an `int` (`10` invalid key, `300` invalid message, `400` From domain not verified, `405` daily limit, `406` all recipients suppressed, `701` message not found), or a client code. |
| `getMessage()` | A human readable message. |
| `retryAfter` | Seconds to wait, from `Retry-After` on a 429, else `null`. |

Client codes: `missing_api_key`, `network_error`, `timeout`, `invalid_response` (a 2xx that is not the expected JSON)
and `http_error` (an error answer that is not the API's JSON). The client never retries on its own: a send has no
idempotency key, so a retry after a timeout could send the mail twice.

## Test keys

A key that starts with `pw_test_` runs every check a live key does and answers like a real send, with a `messageId`,
but queues nothing and counts toward no limit. Use it in CI and local development. Test-key message ids do not exist
in activity, so `emails->get` on one throws code `701`.

## Options

```php
Prawnwire::client(
    apiKey: null,    // default: the PRAWNWIRE_API_KEY environment variable
    baseUrl: null,   // default: https://api.prawnwire.com/v1
    timeout: 30.0,   // seconds for the whole exchange, body included; 0 turns it off
    transport: null, // your own Prawnwire\Http\Transport; default: cURL
);
```

The API key is never part of a `var_dump`, a `print_r`, a serialization, an exception message or a log line of this
package, and the key parameters are marked `#[\SensitiveParameter]`, so a stack trace on PHP 8.2 and newer leaves the
key out too. On PHP 8.1, set `zend.exception_ignore_args=On` in production to keep arguments out of traces.

## The API

Prawnwire's send API is Postmark-compatible: same paths under `https://api.prawnwire.com/v1`, same field names, same
error codes. This package maps it to camelCase. See the [Postmark Email API](https://postmarkapp.com/developer/api/email-api)
for the wire format.

## Development

```sh
composer install
vendor/bin/phpunit                   # the shared conformance cases run against a local mock server
vendor/bin/phpstan analyse           # level max
```

## Releasing (maintainers)

Packagist builds releases from git tags, so there is nothing to upload. Update `Version::VERSION` and `CHANGELOG.md`,
merge to `main`, then tag the merge commit `v<version>` (for example `v0.1.0`) and push the tag. Packagist picks it up
through its GitHub hook. The `composer.json` carries no `version` field on purpose: the tag is the version.

## License

MIT
