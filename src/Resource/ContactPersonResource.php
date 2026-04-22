<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Resource;

use Generator;
use miralsoft\dealsandprojects\api\DTO\ContactPersonDTO;
use miralsoft\dealsandprojects\api\Query\ContactPersonQuery;

/**
 * /api/contactperson — contact-person records (individuals attached to contacts).
 *
 * Per:
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433188 (list)
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433190 (create)
 *
 * @extends AbstractResource<ContactPersonDTO>
 */
final class ContactPersonResource extends AbstractResource
{
    private const string ENDPOINT = '/api/contactperson';

    public function query(): ContactPersonQuery
    {
        return new ContactPersonQuery();
    }

    /** @return list<ContactPersonDTO> */
    public function list(?ContactPersonQuery $query = null): array
    {
        $qs = ($query ?? new ContactPersonQuery())->build();
        return $this->fetchList(self::ENDPOINT . $qs, ContactPersonDTO::class);
    }

    /** @return Generator<int, ContactPersonDTO, void, void> */
    public function cursor(?ContactPersonQuery $query = null): Generator
    {
        return $this->paginateAll(self::ENDPOINT, ContactPersonDTO::class, $query);
    }

    /** @return list<ContactPersonDTO> */
    public function listAll(?ContactPersonQuery $query = null): array
    {
        return iterator_to_array($this->cursor($query), preserve_keys: false);
    }

    /**
     * Creates a contact person for an existing contact.
     *
     * Required: `ContactId`, `LastName`.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): ContactPersonDTO
    {
        return $this->postAndHydrate(self::ENDPOINT, $data, ContactPersonDTO::class);
    }
}
