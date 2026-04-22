<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Integration;

use miralsoft\dealsandprojects\api\DTO\TaskDTO;
use miralsoft\dealsandprojects\api\Query\TaskQuery;
use miralsoft\dealsandprojects\api\Resource\TaskResource;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
final class TaskResourceIntegrationTest extends AbstractIntegrationTestCase
{
    public function test_task_list_returns_typed_dtos(): void
    {
        $tasks = (new TaskResource($this->http))->list(
            TaskQuery::new()->take(5),
        );

        self::assertContainsOnlyInstancesOf(TaskDTO::class, $tasks);
    }
}
