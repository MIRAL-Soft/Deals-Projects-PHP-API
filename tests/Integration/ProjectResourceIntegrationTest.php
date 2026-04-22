<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Integration;

use miralsoft\dealsandprojects\api\DTO\ProjectDTO;
use miralsoft\dealsandprojects\api\Query\ProjectQuery;
use miralsoft\dealsandprojects\api\Resource\ProjectResource;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
final class ProjectResourceIntegrationTest extends AbstractIntegrationTestCase
{
    public function test_project_list_returns_typed_dtos(): void
    {
        $projects = (new ProjectResource($this->http))->list(
            ProjectQuery::new()->take(5),
        );

        self::assertContainsOnlyInstancesOf(ProjectDTO::class, $projects);
    }
}
