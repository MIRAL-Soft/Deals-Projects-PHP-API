<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Integration;

use miralsoft\dealsandprojects\api\DTO\DealDTO;
use miralsoft\dealsandprojects\api\Query\DealQuery;
use miralsoft\dealsandprojects\api\Resource\DealResource;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
final class DealResourceIntegrationTest extends AbstractIntegrationTestCase
{
    public function test_deal_list_returns_typed_dtos(): void
    {
        $deals = (new DealResource($this->http))->list(
            DealQuery::new()->take(5),
        );

        self::assertContainsOnlyInstancesOf(DealDTO::class, $deals);
    }
}
