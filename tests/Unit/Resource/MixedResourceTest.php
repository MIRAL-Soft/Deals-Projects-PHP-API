<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\Resource;

use miralsoft\dealsandprojects\api\Client\HttpClientInterface;
use miralsoft\dealsandprojects\api\Exception\DealsAndProjectsApiException;
use miralsoft\dealsandprojects\api\Resource\MixedResource;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(MixedResource::class)]
final class MixedResourceTest extends TestCase
{
    public function test_create_posts_and_returns_scalar_id(): void
    {
        $http = $this->createMock(HttpClientInterface::class);
        $http->expects(self::once())
            ->method('post')
            ->with('/api/mixed', ['Organization' => 'ACME'])
            ->willReturn(['Id' => 'C28401433']);

        $id = (new MixedResource($http))->create(['Organization' => 'ACME']);

        self::assertSame('C28401433', $id);
    }

    public function test_empty_response_throws_api_exception(): void
    {
        // A 2xx without an identifier used to silently return '' — that empty
        // string would then land in a downstream URL segment and hit a different
        // endpoint (e.g. GET /api/contact/). We now throw instead.
        $http = $this->createMock(HttpClientInterface::class);
        $http->method('post')->willReturn([]);

        $this->expectException(DealsAndProjectsApiException::class);
        $this->expectExceptionMessageMatches('/without an identifier/');
        (new MixedResource($http))->create([]);
    }
}
