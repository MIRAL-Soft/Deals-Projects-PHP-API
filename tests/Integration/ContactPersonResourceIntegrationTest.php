<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Integration;

use miralsoft\dealsandprojects\api\DTO\ContactPersonDTO;
use miralsoft\dealsandprojects\api\Query\ContactPersonQuery;
use miralsoft\dealsandprojects\api\Resource\ContactPersonResource;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
final class ContactPersonResourceIntegrationTest extends AbstractIntegrationTestCase
{
    public function test_contact_person_list_returns_typed_dtos(): void
    {
        $people = (new ContactPersonResource($this->http))->list(
            ContactPersonQuery::new()->take(5),
        );

        self::assertContainsOnlyInstancesOf(ContactPersonDTO::class, $people);
    }
}
