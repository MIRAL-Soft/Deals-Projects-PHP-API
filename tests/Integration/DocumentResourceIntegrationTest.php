<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Integration;

use miralsoft\dealsandprojects\api\DTO\DocumentDTO;
use miralsoft\dealsandprojects\api\Query\DocumentQuery;
use miralsoft\dealsandprojects\api\Resource\DocumentResource;
use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
final class DocumentResourceIntegrationTest extends AbstractIntegrationTestCase
{
    public function test_document_list_returns_typed_dtos(): void
    {
        $docs = (new DocumentResource($this->http))->list(
            DocumentQuery::new()->take(5),
        );

        self::assertContainsOnlyInstancesOf(DocumentDTO::class, $docs);
    }
}
