<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Util;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Formats and parses timestamps in the shape Deals & Projects expects.
 *
 * The API consistently uses "yyyy-MM-ddTHH:mm:ss" (ISO-8601 without time-zone
 * offset) in both directions. This helper centralises the conversion so we
 * never accidentally emit a RFC-3339 string (which has the "+02:00" suffix)
 * that the server would silently misinterpret.
 */
final class DateFormatter
{
    /** D&P wire format: "2026-04-22T10:59:28". */
    public const string FORMAT = 'Y-m-d\TH:i:s';

    /**
     * Formats a DateTime into the D&P string format.
     * A null value passes through unchanged so callers can pipe optional fields.
     */
    public static function format(?DateTimeInterface $value): ?string
    {
        return $value?->format(self::FORMAT);
    }

    /**
     * Parses a D&P date string into a DateTimeImmutable.
     *
     * Accepts both the documented "yyyy-MM-ddTHH:mm:ss" format and a few
     * commonly seen variants (date-only, RFC-3339 with offset, with milliseconds)
     * so defensive parsing never loses an incoming value.
     *
     * @throws InvalidArgumentException when the string cannot be parsed.
     */
    public static function parse(?string $value): ?DateTimeImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        // Preferred canonical format first — fastest path.
        $parsed = DateTimeImmutable::createFromFormat(self::FORMAT, $value);
        if ($parsed instanceof DateTimeImmutable) {
            return $parsed;
        }

        // Fall back to the permissive PHP parser for dialects we've seen in the wild.
        try {
            return new DateTimeImmutable($value);
        } catch (\Throwable $e) {
            throw new InvalidArgumentException(
                "Unable to parse Deals & Projects date string: {$value}",
                previous: $e,
            );
        }
    }
}
