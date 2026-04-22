<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Query;

/**
 * Query builder for GET /api/contactperson.
 *
 * Per https://help.dealsandprojects.com/support/solutions/articles/77000433188
 */
final class ContactPersonQuery extends QueryBuilder
{
    public function contactId(?int $id): self
    {
        return $this->setIfNotNull('ContactId', $id);
    }

    public function mainCategory(?string $name): self
    {
        return $this->setIfNotNull('MainCategory', $name);
    }

    public function tag(?string $tag): self
    {
        return $this->setIfNotNull('Tag', $tag);
    }

    public function fulltext(?string $text): self
    {
        return $this->setIfNotNull('Fulltext', $text);
    }

    /** Comma-separated city names of the parent contact. */
    public function contactCity(?string $cities): self
    {
        return $this->setIfNotNull('ContactCity', $cities);
    }

    /** Comma-separated ZIP codes of the parent contact (partial allowed). */
    public function contactZipCodes(?string $codes): self
    {
        return $this->setIfNotNull('ContactZipCodes', $codes);
    }

    /** Comma-separated country names of the parent contact. */
    public function contactCountries(?string $countries): self
    {
        return $this->setIfNotNull('ContactCountries', $countries);
    }

    public function hasEmailAddress(?bool $only): self
    {
        return $this->setIfNotNull('HasEMailAddress', $only);
    }

    public function isActive(?bool $only): self
    {
        return $this->setIfNotNull('IsActive', $only);
    }
}
