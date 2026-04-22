<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\Resource;

use miralsoft\dealsandprojects\api\Client\HttpClientInterface;
use miralsoft\dealsandprojects\api\DTO\ContactDTO;
use miralsoft\dealsandprojects\api\Exception\NotFoundException;
use miralsoft\dealsandprojects\api\Query\ContactQuery;
use miralsoft\dealsandprojects\api\Resource\ContactResource;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ContactResource::class)]
final class ContactResourceTest extends TestCase
{
    public function test_list_forwards_query_parameters(): void
    {
        $http = $this->createMock(HttpClientInterface::class);
        $http->expects(self::once())
            ->method('get')
            ->with(self::stringContains('/api/contact?'))
            ->willReturn([]);

        $query = ContactQuery::new()->mainCategory('Kunde')->take(25);
        (new ContactResource($http))->list($query);
    }

    public function test_find_raises_not_found_on_empty_response(): void
    {
        $http = $this->createMock(HttpClientInterface::class);
        $http->method('get')->willReturn([]);

        $this->expectException(NotFoundException::class);
        (new ContactResource($http))->find(999);
    }

    public function test_find_hydrates_single_record(): void
    {
        $http = $this->createMock(HttpClientInterface::class);
        $http->expects(self::once())
            ->method('get')
            ->with('/api/contact/42')
            ->willReturn(['Id' => 42, 'Organization' => 'ACME']);

        $contact = (new ContactResource($http))->find(42);

        self::assertSame(42, $contact->id);
        self::assertSame('ACME', $contact->organization);
    }

    public function test_update_puts_to_id_path(): void
    {
        $http = $this->createMock(HttpClientInterface::class);
        $http->expects(self::once())
            ->method('put')
            ->with('/api/contact/42', ['CustomerNo' => '25'])
            ->willReturn(['Id' => 42, 'CustomerNo' => '25']);

        $contact = (new ContactResource($http))->update(42, ['CustomerNo' => '25']);

        self::assertSame(42, $contact->id);
        self::assertSame('25', $contact->customerNo);
    }

    public function test_find_rejects_path_traversal_ids(): void
    {
        // A server-supplied "ID" containing slashes or ".." must never be
        // concatenated into the URL — that would let a malicious (or buggy)
        // server nudge the client into hitting a different endpoint.
        $http = $this->createMock(HttpClientInterface::class);
        $http->expects(self::never())->method('get');

        $this->expectException(\InvalidArgumentException::class);
        (new ContactResource($http))->find('../user');
    }

    public function test_find_rejects_backslash_ids(): void
    {
        $http = $this->createMock(HttpClientInterface::class);

        $this->expectException(\InvalidArgumentException::class);
        (new ContactResource($http))->find('foo\\bar');
    }

    public function test_find_url_encodes_special_characters_in_ids(): void
    {
        $http = $this->createMock(HttpClientInterface::class);
        // Space in an ID must be percent-encoded (%20), not left raw.
        $http->expects(self::once())
            ->method('get')
            ->with('/api/contact/C%20123')
            ->willReturn(['Id' => 'C 123']);

        (new ContactResource($http))->find('C 123');
    }
}
