<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Resource;

use miralsoft\dealsandprojects\api\DTO\CustomTableEntryDTO;
use miralsoft\dealsandprojects\api\Query\CustomTableEntryQuery;

/**
 * /api/customtableentry — rows of user-defined custom tables.
 *
 * Per:
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433189 (list)
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433195 (create)
 *
 * Both list and create require `TableName`. Listing is always table-scoped,
 * which is why this resource does not expose a cursor helper that would
 * otherwise need to be built from a table-less base query.
 *
 * @extends AbstractResource<CustomTableEntryDTO>
 */
final class CustomTableEntryResource extends AbstractResource
{
    private const string ENDPOINT = '/api/customtableentry';

    public function query(string $tableName): CustomTableEntryQuery
    {
        return (new CustomTableEntryQuery())->tableName($tableName);
    }

    /** @return list<CustomTableEntryDTO> */
    public function list(CustomTableEntryQuery $query): array
    {
        return $this->fetchList(self::ENDPOINT . $query->build(), CustomTableEntryDTO::class);
    }

    /**
     * Creates a new entry. Required: `TableName`.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): CustomTableEntryDTO
    {
        return $this->postAndHydrate(self::ENDPOINT, $data, CustomTableEntryDTO::class);
    }
}
