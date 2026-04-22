<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Resource;

use Generator;
use miralsoft\dealsandprojects\api\DTO\ContactDTO;
use miralsoft\dealsandprojects\api\Query\ContactQuery;

/**
 * /api/contact — contact records (companies or private persons).
 *
 * The API documents GET (list + single) and PUT, but POST /api/contact is
 * *not* a documented endpoint; contact creation goes through {@see MixedResource}
 * (/api/mixed) so contacts and contact persons are created atomically.
 *
 * Per:
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433185 (list)
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433174 (overview with GET /id)
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433178 (PUT example)
 *
 * @extends AbstractResource<ContactDTO>
 */
final class ContactResource extends AbstractResource
{
    private const string ENDPOINT = '/api/contact';

    public function query(): ContactQuery
    {
        return new ContactQuery();
    }

    /** @return list<ContactDTO> */
    public function list(?ContactQuery $query = null): array
    {
        $qs = ($query ?? new ContactQuery())->build();
        return $this->fetchList(self::ENDPOINT . $qs, ContactDTO::class);
    }

    /** @return Generator<int, ContactDTO, void, void> */
    public function cursor(?ContactQuery $query = null): Generator
    {
        return $this->paginateAll(self::ENDPOINT, ContactDTO::class, $query);
    }

    /** @return list<ContactDTO> */
    public function listAll(?ContactQuery $query = null): array
    {
        return iterator_to_array($this->cursor($query), preserve_keys: false);
    }

    public function find(int|string $id): ContactDTO
    {
        return $this->fetchOne(self::ENDPOINT . '/' . $this->pathSegment($id), ContactDTO::class);
    }

    /**
     * Updates a contact by ID (PUT /api/contact/{id}).
     *
     * The official PHP example performs a read-modify-write cycle: GET the
     * whole record, mutate the fields you want to change, then PUT the whole
     * object back. Partial updates are not documented — callers are responsible
     * for supplying a complete payload.
     *
     * @param array<string, mixed> $data
     */
    public function update(int|string $id, array $data): ContactDTO
    {
        return $this->putAndHydrate(
            self::ENDPOINT . '/' . $this->pathSegment($id),
            $data,
            ContactDTO::class,
        );
    }
}
