<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Query;

/**
 * Query builder for GET /api/contact.
 *
 * Per https://help.dealsandprojects.com/support/solutions/articles/77000433185
 */
final class ContactQuery extends QueryBuilder
{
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

    /** One or more comma-separated city names. */
    public function city(?string $cities): self
    {
        return $this->setIfNotNull('City', $cities);
    }

    /** Comma-separated ZIP codes; partial codes are allowed. */
    public function zipCodes(?string $codes): self
    {
        return $this->setIfNotNull('ZipCodes', $codes);
    }

    /** Comma-separated country names. */
    public function country(?string $countries): self
    {
        return $this->setIfNotNull('Country', $countries);
    }

    public function hasEmailAddress(?bool $only): self
    {
        return $this->setIfNotNull('HasEMailAddress', $only);
    }

    /** When omitted, the server returns only active contacts. */
    public function isActive(?bool $only): self
    {
        return $this->setIfNotNull('IsActive', $only);
    }
}
