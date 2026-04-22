<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\Client;

use miralsoft\dealsandprojects\api\Client\DealsAndProjectsClient;
use miralsoft\dealsandprojects\api\Client\HttpClientInterface;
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
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DealsAndProjectsClient::class)]
final class DealsAndProjectsClientTest extends TestCase
{
    private function client(): DealsAndProjectsClient
    {
        return new DealsAndProjectsClient(new DealsAndProjectsConfig(
            email:  'a@b.com',
            apiKey: 'k',
        ));
    }

    public function test_each_resource_accessor_returns_expected_type(): void
    {
        $client = $this->client();

        self::assertInstanceOf(ContactResource::class,          $client->contacts());
        self::assertInstanceOf(ContactPersonResource::class,    $client->contactPersons());
        self::assertInstanceOf(MixedResource::class,            $client->mixed());
        self::assertInstanceOf(ProjectResource::class,          $client->projects());
        self::assertInstanceOf(DealResource::class,             $client->deals());
        self::assertInstanceOf(OrderResource::class,            $client->orders());
        self::assertInstanceOf(DocumentResource::class,         $client->documents());
        self::assertInstanceOf(TaskResource::class,             $client->tasks());
        self::assertInstanceOf(UserResource::class,             $client->users());
        self::assertInstanceOf(HistoryResource::class,          $client->history());
        self::assertInstanceOf(CustomTableEntryResource::class, $client->customTableEntry());
        self::assertInstanceOf(CtiResource::class,              $client->cti());
    }

    public function test_resource_accessors_return_the_same_instance_on_subsequent_calls(): void
    {
        $client = $this->client();

        self::assertSame($client->projects(), $client->projects());
        self::assertSame($client->contacts(), $client->contacts());
    }

    public function test_http_accessor_returns_the_internal_client(): void
    {
        self::assertInstanceOf(HttpClientInterface::class, $this->client()->http());
    }
}
