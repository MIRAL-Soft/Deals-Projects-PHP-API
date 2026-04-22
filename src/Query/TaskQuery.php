<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Query;

/**
 * Query builder for GET /api/task.
 *
 * Per https://help.dealsandprojects.com/support/solutions/articles/77000433194
 */
final class TaskQuery extends QueryBuilder
{
    /** Filter by user — accepts a name or email address. */
    public function userName(?string $name): self
    {
        return $this->setIfNotNull('UserName', $name);
    }

    public function contactId(?int $id): self
    {
        return $this->setIfNotNull('ContactId', $id);
    }

    public function projectId(?int $id): self
    {
        return $this->setIfNotNull('ProjectId', $id);
    }

    public function fulltext(?string $text): self
    {
        return $this->setIfNotNull('Fulltext', $text);
    }

    /**
     * `true` → only closed tasks; `false` → only open tasks.
     */
    public function isClosed(?bool $flag): self
    {
        return $this->setIfNotNull('IsClosed', $flag);
    }

    public function state(?string $state): self
    {
        return $this->setIfNotNull('State', $state);
    }
}
