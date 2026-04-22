<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Resource;

use Generator;
use miralsoft\dealsandprojects\api\DTO\DealDTO;
use miralsoft\dealsandprojects\api\Query\DealQuery;

/**
 * /api/deal — deal records.
 *
 * Per:
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433182 (list)
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433181 (create)
 *
 * @extends AbstractResource<DealDTO>
 */
final class DealResource extends AbstractResource
{
    private const string ENDPOINT = '/api/deal';

    public function query(): DealQuery
    {
        return new DealQuery();
    }

    /** @return list<DealDTO> */
    public function list(?DealQuery $query = null): array
    {
        $qs = ($query ?? new DealQuery())->build();
        return $this->fetchList(self::ENDPOINT . $qs, DealDTO::class);
    }

    /** @return Generator<int, DealDTO, void, void> */
    public function cursor(?DealQuery $query = null): Generator
    {
        return $this->paginateAll(self::ENDPOINT, DealDTO::class, $query);
    }

    /** @return list<DealDTO> */
    public function listAll(?DealQuery $query = null): array
    {
        return iterator_to_array($this->cursor($query), preserve_keys: false);
    }

    public function find(int $id): DealDTO
    {
        return $this->fetchOne(self::ENDPOINT . '/' . $this->pathSegment($id), DealDTO::class);
    }

    /**
     * Creates a new deal. Required: `Name`.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): DealDTO
    {
        return $this->postAndHydrate(self::ENDPOINT, $data, DealDTO::class);
    }
}
