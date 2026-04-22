<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Resource;

use Generator;
use miralsoft\dealsandprojects\api\DTO\OrderDTO;
use miralsoft\dealsandprojects\api\Query\OrderQuery;

/**
 * /api/order — commercial documents (offers, invoices, credit notes, …).
 *
 * Per:
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433183 (list)
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433184 (create)
 *
 * @extends AbstractResource<OrderDTO>
 */
final class OrderResource extends AbstractResource
{
    private const string ENDPOINT = '/api/order';

    public function query(): OrderQuery
    {
        return new OrderQuery();
    }

    /** @return list<OrderDTO> */
    public function list(?OrderQuery $query = null): array
    {
        $qs = ($query ?? new OrderQuery())->build();
        return $this->fetchList(self::ENDPOINT . $qs, OrderDTO::class);
    }

    /** @return Generator<int, OrderDTO, void, void> */
    public function cursor(?OrderQuery $query = null): Generator
    {
        return $this->paginateAll(self::ENDPOINT, OrderDTO::class, $query);
    }

    /** @return list<OrderDTO> */
    public function listAll(?OrderQuery $query = null): array
    {
        return iterator_to_array($this->cursor($query), preserve_keys: false);
    }

    public function find(int $id): OrderDTO
    {
        return $this->fetchOne(self::ENDPOINT . '/' . $this->pathSegment($id), OrderDTO::class);
    }

    /**
     * Creates a new order. Required: `Subject`, `OrderType`, `Items`, and one
     * of `Contact` / `ContactId` / `Person` / `PersonId`.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): OrderDTO
    {
        return $this->postAndHydrate(self::ENDPOINT, $data, OrderDTO::class);
    }
}
