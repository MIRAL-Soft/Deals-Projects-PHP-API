<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\Resource;

use miralsoft\dealsandprojects\api\Client\HttpClientInterface;
use miralsoft\dealsandprojects\api\DTO\UserDTO;
use miralsoft\dealsandprojects\api\Resource\UserResource;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(UserResource::class)]
final class UserResourceTest extends TestCase
{
    public function test_list_returns_dtos_for_each_user(): void
    {
        $http = $this->createMock(HttpClientInterface::class);
        $http->expects(self::once())
            ->method('get')
            ->with('/api/user')
            ->willReturn([
                ['Id' => 1, 'FirstName' => 'Alice', 'LastName' => 'A', 'EmailAddress' => 'a@x.com', 'Gender' => 'Female', 'IsAdministrator' => true,  'IsActive' => true],
                ['Id' => 2, 'FirstName' => 'Bob',   'LastName' => 'B', 'EmailAddress' => 'b@x.com', 'Gender' => 'Male',   'IsAdministrator' => false, 'IsActive' => true],
            ]);

        $resource = new UserResource($http);
        $users    = $resource->list();

        self::assertCount(2, $users);
        self::assertContainsOnlyInstancesOf(UserDTO::class, $users);
        self::assertSame('Alice', $users[0]->firstName);
        self::assertSame('Bob',   $users[1]->firstName);
    }

    public function test_list_returns_empty_array_when_server_returns_empty(): void
    {
        $http = $this->createMock(HttpClientInterface::class);
        $http->method('get')->willReturn([]);

        self::assertSame([], (new UserResource($http))->list());
    }
}
