<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Query;

use DateTimeInterface;
use miralsoft\dealsandprojects\api\Enum\OrderType;

/**
 * Query builder for GET /api/order.
 *
 * Per https://help.dealsandprojects.com/support/solutions/articles/77000433183
 */
final class OrderQuery extends QueryBuilder
{
    public function contactId(?int $id): self
    {
        return $this->setIfNotNull('ContactId', $id);
    }

    public function personId(?int $id): self
    {
        return $this->setIfNotNull('PersonId', $id);
    }

    public function projectId(?int $id): self
    {
        return $this->setIfNotNull('ProjectId', $id);
    }

    public function userId(?int $id): self
    {
        return $this->setIfNotNull('UserId', $id);
    }

    public function orderType(OrderType|string|null $type): self
    {
        if ($type instanceof OrderType) {
            $type = $type->value;
        }
        return $this->setIfNotNull('OrderType', $type);
    }

    /**
     * Filter by order state. Per the docs, this parameter is ignored unless
     * `orderType()` has been set; valid values depend on the selected type.
     */
    public function orderState(?string $state): self
    {
        return $this->setIfNotNull('OrderState', $state);
    }

    public function fromDate(?DateTimeInterface $date): self
    {
        return $this->setIfNotNull('FromDate', $date);
    }

    public function toDate(?DateTimeInterface $date): self
    {
        return $this->setIfNotNull('ToDate', $date);
    }

    public function isDraft(?bool $only): self
    {
        return $this->setIfNotNull('IsDraft', $only);
    }
}
