<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\Resource;

use miralsoft\dealsandprojects\api\Client\HttpClientInterface;
use miralsoft\dealsandprojects\api\Resource\CtiResource;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CtiResource::class)]
final class CtiResourceTest extends TestCase
{
    public function test_new_call_hits_versioned_cti_path(): void
    {
        $http = $this->createMock(HttpClientInterface::class);
        $http->expects(self::once())
            ->method('post')
            ->with(
                '/v1/CTI/NewCall',
                ['CallId' => 'abc-123', 'Number' => '+491791141900', 'UserId' => 7, 'UserName' => 'alice'],
            )
            ->willReturn([]);

        (new CtiResource($http))->newCall('abc-123', '+491791141900', 7, 'alice');
    }

    public function test_optional_fields_are_omitted_when_null(): void
    {
        $http = $this->createMock(HttpClientInterface::class);
        $http->expects(self::once())
            ->method('post')
            ->with('/v1/CTI/CallHangup', ['CallId' => 'x', 'Number' => '123']);

        (new CtiResource($http))->callHangup('x', '123');
    }
}
