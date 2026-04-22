<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Resource;

use Generator;
use miralsoft\dealsandprojects\api\DTO\DocumentDTO;
use miralsoft\dealsandprojects\api\Query\DocumentQuery;

/**
 * /api/document — document records attached to contacts, persons, projects.
 *
 * Per:
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433186 (list)
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433177 (upload)
 *
 * @extends AbstractResource<DocumentDTO>
 */
final class DocumentResource extends AbstractResource
{
    private const string ENDPOINT = '/api/document';

    public function query(): DocumentQuery
    {
        return new DocumentQuery();
    }

    /** @return list<DocumentDTO> */
    public function list(?DocumentQuery $query = null): array
    {
        $qs = ($query ?? new DocumentQuery())->build();
        return $this->fetchList(self::ENDPOINT . $qs, DocumentDTO::class);
    }

    /** @return Generator<int, DocumentDTO, void, void> */
    public function cursor(?DocumentQuery $query = null): Generator
    {
        return $this->paginateAll(self::ENDPOINT, DocumentDTO::class, $query);
    }

    /** @return list<DocumentDTO> */
    public function listAll(?DocumentQuery $query = null): array
    {
        return iterator_to_array($this->cursor($query), preserve_keys: false);
    }

    public function find(int $id): DocumentDTO
    {
        return $this->fetchOne(self::ENDPOINT . '/' . $this->pathSegment($id), DocumentDTO::class);
    }

    /**
     * Uploads a new document (multipart/form-data).
     *
     * The metadata array carries fields like `Title`, `DateTime`, `UserId`,
     * `ContactId`/`Contact`, `PersonId`/`Person`, `ProjectId`, `IsOutbound`,
     * `WithHistory`. At least one of contact / person / project must be set
     * for the server to accept the upload.
     *
     * @param array<string, scalar|null> $metadata
     * @param string                     $filePath Absolute path to the file.
     */
    public function upload(array $metadata, string $filePath): DocumentDTO
    {
        $response = $this->http->postMultipart(self::ENDPOINT, $metadata, $filePath);
        /** @var array<string, mixed> $response  Upload responses describe the created record. */
        return DocumentDTO::fromArray($response);
    }
}
