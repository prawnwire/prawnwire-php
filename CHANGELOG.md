# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the package follows
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.2.0] - 2026-12-27

Every change is additive, except that a contact now carries `userId`. The conformance suite is now 267 cases.

### Added

- Sending with templates: `emails->sendWithTemplate()` and `emails->sendBatchWithTemplates()`.
- `templates->list()`, `create()`, `get()`, `edit()`, `delete()`, `stats()` and `validate()`.
- `events`, `segments`, `forms`, `goals`, `folders`, `campaigns`, `flows`, `newsletters`, `themes`, `footers`, `components`, `assets` and
  `sendingAddresses` resources, `lists->get()`, `create()`, `update()`, `delete()` and `setFooter()`, `fields->create()` and `delete()`,
  `contacts->batch()`, `delete()`, `suppression()` and `suppressionRemove()`, and `suppressions->settings()` and `updateSettings()`.
- Contacts are found by `userId`: `contacts->upsert()` takes `userId`, `language` and `subscribed`, `contacts->list()` takes `userId`, and
  `contacts->addTagByUserId()` and `removeTagByUserId()`.

## [0.1.0] - 2026-12-11

### Added

- `Prawnwire::client($apiKey)` and the `Client` it returns, with one resource per area of the API. PHP 8.1 and newer;
  the only requirements are `ext-curl` and `ext-json`.
- All 46 operations of the API: `me`, `emails`, `suppressions`, `domains`, `members`, `plans`, `contacts`, `lists`,
  `fields`, `tags`, `hooks`, `agentMailboxes` (with `messages` and `threads`) and `agentWebhooks`.
- camelCase options and results; unknown response fields and unknown enum values are accepted.
- `PrawnwireException` with `status`, `errorCode` (an `int` or a `string`), `message` and `retryAfter`, for both error
  shapes of the API, a body of neither shape, network failures (`network_error`) and timeouts (`timeout`).
- `Webhook::verifySignature()` for the `Prawnwire-Signature` header.
- A `Transport` interface, with a cURL transport by default, so requests can be routed elsewhere.
- A `User-Agent` of `prawnwire-php/<version>` on every request. The client never retries, never sleeps and never
  exposes the API key in a dump, a serialization, an exception or a log line.
