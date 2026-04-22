<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Integration;

use miralsoft\dealsandprojects\api\DTO\UserDTO;
use miralsoft\dealsandprojects\api\Resource\UserResource;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
final class UserResourceIntegrationTest extends AbstractIntegrationTestCase
{
    public function test_user_list_returns_typed_dtos(): void
    {
        $users = (new UserResource($this->http))->list();

        self::assertContainsOnlyInstancesOf(UserDTO::class, $users);
        // The installation always has at least one user — the one whose key we're using.
        self::assertNotEmpty($users);
    }
}
