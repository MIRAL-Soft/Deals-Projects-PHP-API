<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Query;

/**
 * Query builder for GET /api/document.
 *
 * Per https://help.dealsandprojects.com/support/solutions/articles/77000433186
 */
final class DocumentQuery extends QueryBuilder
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

    /**
     * Sort order — the docs expose "Name" (ascending) and "Date" (descending,
     * which is the server default).
     */
    public function orderBy(?string $field): self
    {
        return $this->setIfNotNull('OrderBy', $field);
    }
}
