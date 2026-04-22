<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\Resource;

use miralsoft\dealsandprojects\api\Client\HttpClientInterface;
use miralsoft\dealsandprojects\api\DTO\HistoryEntryDTO;
use miralsoft\dealsandprojects\api\Resource\HistoryResource;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HistoryResource::class)]
final class HistoryResourceTest extends TestCase
{
    public function test_create_posts_and_returns_id_string(): void
    {
        $http = $this->createMock(HttpClientInterface::class);
        $http->expects(self::once())
            ->method('post')
            ->with('/api/history', self::callback(fn($arr) => $arr['Content'] === '<p>hi</p>'))
            ->willReturn(['Id' => 98765]);

        $id = (new HistoryResource($http))->create(['Content' => '<p>hi</p>']);

        self::assertSame('98765', $id);
    }

    public function test_create_from_dto_serialises_and_posts(): void
    {
        $http = $this->createMock(HttpClientInterface::class);
        $http->expects(self::once())
            ->method('post')
            ->with('/api/history', self::callback(fn($arr) => ($arr['IsHTML'] ?? null) === true))
            ->willReturn(['Id' => 'H1']);

        $dto = new HistoryEntryDTO(content: '<p>Test</p>', isHtml: true);
        self::assertSame('H1', (new HistoryResource($http))->createFromDto($dto));
    }
}
