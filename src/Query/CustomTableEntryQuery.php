<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Query;

use InvalidArgumentException;

/**
 * Query builder for GET /api/customtableentry.
 *
 * `TableName` is mandatory for this endpoint — the builder enforces it in
 * its {@see build()} override so the caller gets a clear error at the library
 * boundary rather than a 400 from the server.
 *
 * Per https://help.dealsandprojects.com/support/solutions/articles/77000433189
 */
final class CustomTableEntryQuery extends QueryBuilder
{
    /** The table's internal name (required by the endpoint). */
    public function tableName(string $name): self
    {
        return $this->setIfNotNull('TableName', $name);
    }

    /** Filter by owner — a contact ID or project ID. */
    public function ownerId(int|string|null $id): self
    {
        return $this->setIfNotNull('OwnerId', $id === null ? null : (string) $id);
    }

    /** Filter by the user who created the entry. */
    public function userId(?int $id): self
    {
        return $this->setIfNotNull('UserId', $id);
    }

    public function build(): string
    {
        if (!isset($this->params['TableName'])) {
            throw new InvalidArgumentException(
                'CustomTableEntryQuery: tableName() is required before build().',
            );
        }
        return parent::build();
    }
}
