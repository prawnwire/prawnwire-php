<?php

declare(strict_types=1);

namespace Prawnwire;

use Prawnwire\Exceptions\PrawnwireException;
use Prawnwire\Http\CurlTransport;
use Prawnwire\Http\Transport;
use Prawnwire\Internal\Api;
use Prawnwire\Internal\Wire;
use Prawnwire\Resources\AgentMailboxes;
use Prawnwire\Resources\AgentWebhooks;
use Prawnwire\Resources\Assets;
use Prawnwire\Resources\Campaigns;
use Prawnwire\Resources\Components;
use Prawnwire\Resources\Contacts;
use Prawnwire\Resources\Domains;
use Prawnwire\Resources\Emails;
use Prawnwire\Resources\Events;
use Prawnwire\Resources\Fields;
use Prawnwire\Resources\Flows;
use Prawnwire\Resources\Folders;
use Prawnwire\Resources\Footers;
use Prawnwire\Resources\Forms;
use Prawnwire\Resources\Goals;
use Prawnwire\Resources\Hooks;
use Prawnwire\Resources\Lists;
use Prawnwire\Resources\Members;
use Prawnwire\Resources\Newsletters;
use Prawnwire\Resources\Plans;
use Prawnwire\Resources\Segments;
use Prawnwire\Resources\SendingAddresses;
use Prawnwire\Resources\Suppressions;
use Prawnwire\Resources\Tags;
use Prawnwire\Resources\Templates;
use Prawnwire\Resources\Themes;

/**
 * The Prawnwire API client. Build one with {@see Prawnwire::client()}.
 *
 * A client holds no per-request state, so one instance can serve a whole process. The API key is never part of a
 * dump, a serialization, an exception or a log line of this package.
 */
final class Client
{
    public const ENVIRONMENT_VARIABLE = 'PRAWNWIRE_API_KEY';

    public readonly Emails $emails;
    public readonly Suppressions $suppressions;
    public readonly Domains $domains;
    public readonly Members $members;
    public readonly Plans $plans;
    public readonly Contacts $contacts;
    public readonly Lists $lists;
    public readonly Fields $fields;
    public readonly Tags $tags;
    public readonly Hooks $hooks;
    public readonly AgentMailboxes $agentMailboxes;
    public readonly AgentWebhooks $agentWebhooks;
    public readonly Templates $templates;
    public readonly Events $events;
    public readonly Segments $segments;
    public readonly Forms $forms;
    public readonly Goals $goals;
    public readonly Folders $folders;
    public readonly Campaigns $campaigns;
    public readonly Flows $flows;
    public readonly Newsletters $newsletters;
    public readonly Themes $themes;
    public readonly Components $components;
    public readonly Footers $footers;
    public readonly Assets $assets;
    public readonly SendingAddresses $sendingAddresses;

    private readonly Api $api;

    /**
     * @param string|null $apiKey the API key; without it the client reads the PRAWNWIRE_API_KEY environment variable
     * @param string|null $baseUrl defaults to https://api.prawnwire.com/v1
     * @param float $timeout seconds for the whole exchange, body included; 0 turns it off
     * @param Transport|null $transport how requests are sent; defaults to cURL
     * @throws PrawnwireException with code "missing_api_key" when there is no key
     */
    public function __construct(
        #[\SensitiveParameter]
        ?string $apiKey = null,
        ?string $baseUrl = null,
        float $timeout = 30.0,
        ?Transport $transport = null,
    ) {
        $fromEnvironment = getenv(self::ENVIRONMENT_VARIABLE);
        $key = trim($apiKey ?? (is_string($fromEnvironment) ? $fromEnvironment : ''));
        if ($key === '') {
            throw new PrawnwireException(
                'No API key. Pass one to Prawnwire::client($apiKey) or set the ' . self::ENVIRONMENT_VARIABLE . ' environment variable.',
                0,
                'missing_api_key',
            );
        }
        $this->api = new Api(
            $key,
            rtrim($baseUrl ?? Api::DEFAULT_BASE_URL, '/'),
            $timeout > 0 ? max(1, (int) round($timeout * 1000)) : 0,
            $transport ?? new CurlTransport(),
        );

        $this->emails = new Emails($this->api);
        $this->suppressions = new Suppressions($this->api);
        $this->domains = new Domains($this->api);
        $this->members = new Members($this->api);
        $this->plans = new Plans($this->api);
        $this->contacts = new Contacts($this->api);
        $this->lists = new Lists($this->api);
        $this->fields = new Fields($this->api);
        $this->tags = new Tags($this->api);
        $this->hooks = new Hooks($this->api);
        $this->agentMailboxes = new AgentMailboxes($this->api);
        $this->agentWebhooks = new AgentWebhooks($this->api);
        $this->templates = new Templates($this->api);
        $this->events = new Events($this->api);
        $this->segments = new Segments($this->api);
        $this->forms = new Forms($this->api);
        $this->goals = new Goals($this->api);
        $this->folders = new Folders($this->api);
        $this->campaigns = new Campaigns($this->api);
        $this->flows = new Flows($this->api);
        $this->newsletters = new Newsletters($this->api);
        $this->themes = new Themes($this->api);
        $this->components = new Components($this->api);
        $this->footers = new Footers($this->api);
        $this->assets = new Assets($this->api);
        $this->sendingAddresses = new SendingAddresses($this->api);
    }

    /**
     * The organization and the key the client is authenticated as: `['org' => [...], 'key' => [...]]`.
     *
     * @return array<string, mixed>
     */
    public function me(): array
    {
        return $this->api->call('GET', '/me', [], null, Wire::object(...));
    }
}
