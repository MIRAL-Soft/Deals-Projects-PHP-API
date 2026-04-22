<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Query;

use DateTimeInterface;

/**
 * Query builder for GET /api/deal.
 *
 * Per https://help.dealsandprojects.com/support/solutions/articles/77000433182
 */
final class DealQuery extends QueryBuilder
{
    public function dealState(?string $state): self
    {
        return $this->setIfNotNull('DealState', $state);
    }

    public function userId(?int $id): self
    {
        return $this->setIfNotNull('UserId', $id);
    }

    public function dealStage(?string $stage): self
    {
        return $this->setIfNotNull('DealStage', $stage);
    }

    public function category(?string $category): self
    {
        return $this->setIfNotNull('Category', $category);
    }

    public function expectedDateFrom(?DateTimeInterface $date): self
    {
        return $this->setIfNotNull('ExpectedDateFrom', $date);
    }

    public function expectedDateTo(?DateTimeInterface $date): self
    {
        return $this->setIfNotNull('ExpectedDateTo', $date);
    }

    public function dealWonDateFrom(?DateTimeInterface $date): self
    {
        return $this->setIfNotNull('DealWonDateFrom', $date);
    }

    public function dealWonDateTo(?DateTimeInterface $date): self
    {
        return $this->setIfNotNull('DealWonDateTo', $date);
    }
}
