<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\Resource;

use miralsoft\dealsandprojects\api\Client\HttpClientInterface;
use miralsoft\dealsandprojects\api\Resource\DocumentResource;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DocumentResource::class)]
final class DocumentResourceTest extends TestCase
{
    public function test_upload_delegates_to_post_multipart(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'dap-upload-test-');
        file_put_contents($tempFile, 'hello world');

        try {
            $http = $this->createMock(HttpClientInterface::class);
            $http->expects(self::once())
                ->method('postMultipart')
                ->with('/api/document', ['Title' => 'Demo', 'IsOutbound' => true], $tempFile, 'file')
                ->willReturn(['Id' => 123, 'Title' => 'Demo', 'FileName' => 'hello.txt']);

            $doc = (new DocumentResource($http))->upload(
                ['Title' => 'Demo', 'IsOutbound' => true],
                $tempFile,
            );

            self::assertSame(123, $doc->id);
            self::assertSame('Demo', $doc->title);
        } finally {
            @unlink($tempFile);
        }
    }
}
