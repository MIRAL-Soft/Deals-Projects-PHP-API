<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Integration;

use miralsoft\dealsandprojects\api\DTO\OrderDTO;
use miralsoft\dealsandprojects\api\Query\OrderQuery;
use miralsoft\dealsandprojects\api\Resource\OrderResource;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
final class OrderResourceIntegrationTest extends AbstractIntegrationTestCase
{
    public function test_order_list_returns_typed_dtos(): void
    {
        $orders = (new OrderResource($this->http))->list(
            OrderQuery::new()->take(5),
        );

        self::assertContainsOnlyInstancesOf(OrderDTO::class, $orders);
    }
}
