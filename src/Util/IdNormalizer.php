<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Util;

/**
 * Normalises Deals & Projects record identifiers.
 *
 * The API is inconsistent about ID typing: numeric IDs come back sometimes
 * as integers (`"Id": 28401433`) and sometimes as strings (`"CustomerId": "3916009"`).
 * Contact and person IDs created through /api/mixed even carry a letter
 * prefix (`"C28401433"` for a contact, `"P28401434"` for a person).
 *
 * This helper smooths out those quirks so DTOs and resource methods can
 * accept `int|string` transparently.
 */
final class IdNormalizer
{
    /**
     * Returns the ID as a string, preserving letter-prefixed values untouched.
     * Useful for URL construction where a leading zero must not be dropped.
     */
    public static function toString(int|string $id): string
    {
        return (string) $id;
    }

    /**
     * Returns the numeric part of an ID as an integer.
     *
     * Letter prefixes (`C…`, `P…`, `Document_…`) are stripped before the cast.
     * Returns null when the value does not contain any digits.
     */
    public static function toInt(int|string|null $id): ?int
    {
        if ($id === null || $id === '') {
            return null;
        }
        if (is_int($id)) {
            return $id;
        }
        if (preg_match('/\d+/', $id, $m) === 1) {
            return (int) $m[0];
        }
        return null;
    }

    /**
     * Returns true when the value looks like an ID we can use to build a URL.
     * Accepts integers, numeric strings, and letter-prefixed IDs such as
     * "C28401433" or "Document_33770". The regex is anchored so that a value
     * like "'; DROP TABLE; --1" is NOT accepted just because it contains digits.
     */
    public static function isValid(int|string|null $id): bool
    {
        if ($id === null || $id === '') {
            return false;
        }
        if (is_int($id)) {
            return $id > 0;
        }
        return preg_match('/^[A-Za-z]*_?\d+$/', $id) === 1;
    }
}
