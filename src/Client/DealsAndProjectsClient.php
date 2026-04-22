<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Client;

use GuzzleHttp\Client as GuzzleClient;
use miralsoft\dealsandprojects\api\Config\DealsAndProjectsConfig;
use miralsoft\dealsandprojects\api\Resource\ContactPersonResource;
use miralsoft\dealsandprojects\api\Resource\ContactResource;
use miralsoft\dealsandprojects\api\Resource\CtiResource;
use miralsoft\dealsandprojects\api\Resource\CustomTableEntryResource;
use miralsoft\dealsandprojects\api\Resource\DealResource;
use miralsoft\dealsandprojects\api\Resource\DocumentResource;
use miralsoft\dealsandprojects\api\Resource\HistoryResource;
use miralsoft\dealsandprojects\api\Resource\MixedResource;
use miralsoft\dealsandprojects\api\Resource\OrderResource;
use miralsoft\dealsandprojects\api\Resource\ProjectResource;
use miralsoft\dealsandprojects\api\Resource\TaskResource;
use miralsoft\dealsandprojects\api\Resource\UserResource;
use Psr\Log\LoggerInterface;

/**
 * Main entry point for the Deals & Projects PHP API library.
 *
 * Instantiate once with a {@see DealsAndProjectsConfig}, then access the
 * resource you need via its typed accessor. Resources are created on first
 * access and cached for the lifetime of the client.
 *
 * ```php
 * use miralsoft\dealsandprojects\api\Client\DealsAndProjectsClient;
 * use miralsoft\dealsandprojects\api\Config\DealsAndProjectsConfig;
 * use miralsoft\dealsandprojects\api\Query\ContactQuery;
 *
 * $client = new DealsAndProjectsClient(new DealsAndProjectsConfig(
 *     email:  'admin@example.com',
 *     apiKey: getenv('DAP_API_KEY'),
 * ));
 *
 * // List contacts
 * $contacts = $client->contacts()->list(
 *     ContactQuery::new()->mainCategory('Kunde')->take(50),
 * );
 *
 * // Create a project
 * $project = $client->projects()->create([
 *     'Name'  => 'Website relaunch',
 *     'State' => 'Setup',
 * ]);
 * ```
 */
final class DealsAndProjectsClient
{
    private readonly HttpClient $http;

    private ?ContactResource          $contacts         = null;
    private ?ContactPersonResource    $contactPersons   = null;
    private ?MixedResource            $mixed            = null;
    private ?ProjectResource          $projects         = null;
    private ?DealResource             $deals            = null;
    private ?OrderResource            $orders           = null;
    private ?DocumentResource         $documents        = null;
    private ?TaskResource             $tasks            = null;
    private ?UserResource             $users            = null;
    private ?HistoryResource          $history          = null;
    private ?CustomTableEntryResource $customTableEntry = null;
    private ?CtiResource              $cti              = null;

    public function __construct(
        DealsAndProjectsConfig $config,
        ?GuzzleClient          $guzzle = null,
        ?LoggerInterface       $logger = null,
    ) {
        $this->http = new HttpClient($config, $guzzle, $logger);
    }

    /**
     * Returns the raw HTTP client for operations not yet covered by a typed resource.
     * This is the escape hatch for endpoints documented by Deals & Projects that this
     * library does not expose directly — use sparingly, the typed resources are
     * preferred because they return DTOs and raise typed exceptions.
     */
    public function http(): HttpClientInterface
    {
        return $this->http;
    }

    // -------------------------------------------------------------------------
    // Resource accessors (lazy, cached per instance)
    // -------------------------------------------------------------------------

    public function contacts(): ContactResource
    {
        return $this->contacts ??= new ContactResource($this->http);
    }

    public function contactPersons(): ContactPersonResource
    {
        return $this->contactPersons ??= new ContactPersonResource($this->http);
    }

    /**
     * Atomic "contact + contact person" creation endpoint (/api/mixed).
     * Use this rather than {@see contacts()} when you need to create a contact.
     */
    public function mixed(): MixedResource
    {
        return $this->mixed ??= new MixedResource($this->http);
    }

    public function projects(): ProjectResource
    {
        return $this->projects ??= new ProjectResource($this->http);
    }

    public function deals(): DealResource
    {
        return $this->deals ??= new DealResource($this->http);
    }

    public function orders(): OrderResource
    {
        return $this->orders ??= new OrderResource($this->http);
    }

    public function documents(): DocumentResource
    {
        return $this->documents ??= new DocumentResource($this->http);
    }

    public function tasks(): TaskResource
    {
        return $this->tasks ??= new TaskResource($this->http);
    }

    public function users(): UserResource
    {
        return $this->users ??= new UserResource($this->http);
    }

    public function history(): HistoryResource
    {
        return $this->history ??= new HistoryResource($this->http);
    }

    public function customTableEntry(): CustomTableEntryResource
    {
        return $this->customTableEntry ??= new CustomTableEntryResource($this->http);
    }

    public function cti(): CtiResource
    {
        return $this->cti ??= new CtiResource($this->http);
    }
}
