<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\Resource;

use miralsoft\dealsandprojects\api\Client\HttpClientInterface;
use miralsoft\dealsandprojects\api\Query\ProjectQuery;
use miralsoft\dealsandprojects\api\Resource\ProjectResource;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProjectResource::class)]
final class ProjectResourceTest extends TestCase
{
    public function test_cursor_paginates_until_empty_page(): void
    {
        // Termination is driven by an empty response, NOT by "count < pageSize".
        // Stopping on short pages would under-fetch whenever the server caps Take
        // lower than requested.
        $http = $this->createMock(HttpClientInterface::class);

        $http->expects(self::exactly(3))
            ->method('get')
            ->willReturnCallback(function (string $path) {
                if (str_contains($path, 'Skip=0')) {
                    return array_fill(0, 50, ['Id' => 1]);
                }
                if (str_contains($path, 'Skip=50')) {
                    return array_fill(0, 10, ['Id' => 2]);
                }
                if (str_contains($path, 'Skip=60')) {
                    return [];
                }
                self::fail("Unexpected pagination path: {$path}");
            });

        $resource = new ProjectResource($http);
        $query    = ProjectQuery::new()->take(50);

        $all = iterator_to_array($resource->cursor($query), preserve_keys: false);

        self::assertCount(60, $all);
    }

    public function test_create_posts_and_hydrates(): void
    {
        $http = $this->createMock(HttpClientInterface::class);
        $http->expects(self::once())
            ->method('post')
            ->with('/api/project', ['Name' => 'Y'])
            ->willReturn(['Id' => 7, 'Name' => 'Y']);

        $project = (new ProjectResource($http))->create(['Name' => 'Y']);

        self::assertSame(7, $project->id);
        self::assertSame('Y', $project->name);
    }
}
