<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Integration;

use miralsoft\dealsandprojects\api\DTO\ContactDTO;
use miralsoft\dealsandprojects\api\Query\ContactQuery;
use miralsoft\dealsandprojects\api\Resource\ContactResource;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
final class ContactResourceIntegrationTest extends AbstractIntegrationTestCase
{
    public function test_contact_list_returns_typed_dtos(): void
    {
        $contacts = (new ContactResource($this->http))->list(
            ContactQuery::new()->take(5),
        );

        self::assertContainsOnlyInstancesOf(ContactDTO::class, $contacts);
    }

    public function test_contact_list_is_bounded_by_take(): void
    {
        $contacts = (new ContactResource($this->http))->list(
            ContactQuery::new()->take(3),
        );

        self::assertLessThanOrEqual(3, count($contacts));
    }
}
