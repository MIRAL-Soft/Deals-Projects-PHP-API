<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Query;

use DateTimeInterface;

/**
 * Query builder for GET /api/project.
 *
 * Per https://help.dealsandprojects.com/support/solutions/articles/77000433180
 */
final class ProjectQuery extends QueryBuilder
{
    /**
     * Controls archived-project visibility.
     *  - `true`  → only archived projects are returned.
     *  - `false` → archived projects are excluded (server default).
     *  - `null`  → parameter not set (all projects, including archived, are returned).
     */
    public function evenStoredProjects(?bool $flag): self
    {
        return $this->setIfNotNull('EvenStoredProjects', $flag);
    }

    /** Filter by project manager ID. */
    public function userId(?int $id): self
    {
        return $this->setIfNotNull('UserId', $id);
    }

    public function projectState(?string $state): self
    {
        return $this->setIfNotNull('ProjectState', $state);
    }

    public function category(?string $category): self
    {
        return $this->setIfNotNull('Category', $category);
    }

    /** Projects whose end date is on or after this date. */
    public function startDate(?DateTimeInterface $date): self
    {
        return $this->setIfNotNull('StartDate', $date);
    }

    /** Projects whose start date is on or before this date. */
    public function endDate(?DateTimeInterface $date): self
    {
        return $this->setIfNotNull('EndDate', $date);
    }
}
