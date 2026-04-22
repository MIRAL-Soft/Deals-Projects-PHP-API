<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\Resource;

use InvalidArgumentException;
use miralsoft\dealsandprojects\api\Client\HttpClientInterface;
use miralsoft\dealsandprojects\api\Query\CustomTableEntryQuery;
use miralsoft\dealsandprojects\api\Resource\CustomTableEntryResource;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CustomTableEntryResource::class)]
#[CoversClass(CustomTableEntryQuery::class)]
final class CustomTableEntryResourceTest extends TestCase
{
    public function test_query_without_table_name_fails(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $http = $this->createMock(HttpClientInterface::class);
        (new CustomTableEntryResource($http))->list(new CustomTableEntryQuery());
    }

    public function test_list_carries_table_name_in_query_string(): void
    {
        $http = $this->createMock(HttpClientInterface::class);
        $http->expects(self::once())
            ->method('get')
            ->with(self::stringContains('TableName=Test_Tabelle'))
            ->willReturn([]);

        $query = (new CustomTableEntryResource($http))->query('Test_Tabelle');
        (new CustomTableEntryResource($http))->list($query);
    }
}
