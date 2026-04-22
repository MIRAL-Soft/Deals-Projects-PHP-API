<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\DTO;

use DateTimeImmutable;
use DateTimeInterface;
use miralsoft\dealsandprojects\api\Util\DateFormatter;
use miralsoft\dealsandprojects\api\Util\IdNormalizer;

/**
 * Base class for every Deals & Projects DTO.
 *
 * Subclasses own the field list (as `readonly` properties) and implement
 * {@see fromArray()} / {@see toArray()} to convert between wire format and
 * strongly-typed PHP objects. This base class only provides helpers for
 * defensive type coercion — the Deals & Projects API is loose about typing
 * (IDs come back as int or string, booleans occasionally as strings, dates in
 * mildly varying formats), so every DTO should normalise its input.
 */
abstract class AbstractDTO
{
    /**
     * Hydrates a DTO from an associative array (typically a decoded JSON response).
     *
     * @param array<string, mixed> $data
     */
    abstract public static function fromArray(array $data): static;

    /**
     * Serialises the DTO back to an associative array with API-compatible keys.
     * Null values are stripped so partial updates stay partial.
     *
     * @return array<string, mixed>
     */
    abstract public function toArray(): array;

    // -------------------------------------------------------------------------
    // Type-coercion helpers (all static, side-effect free)
    // -------------------------------------------------------------------------

    /**
     * Returns the value as string, or null when missing / empty.
     *
     * @param array<string, mixed> $data
     */
    protected static function stringOrNull(array $data, string $key): ?string
    {
        if (!array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }
        $value = $data[$key];
        if (is_scalar($value)) {
            $value = (string) $value;
            return $value === '' ? null : $value;
        }
        return null;
    }

    /**
     * Returns an identifier preserving its original wire type.
     *
     * The Deals & Projects API is inconsistent: the same field (e.g. `CustomerId`)
     * comes back as an int in some responses and as a numeric or letter-prefixed
     * string in others. DTOs that type such fields as `int|string|null` use this
     * helper to keep whatever the server sent without silently converting it.
     *
     * @param array<string, mixed> $data
     */
    protected static function idOrNull(array $data, string $key): int|string|null
    {
        if (!array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '') {
            return null;
        }
        $value = $data[$key];
        if (is_int($value) || is_string($value)) {
            return $value;
        }
        if (is_numeric($value)) {
            return (int) $value;
        }
        return null;
    }

    /**
     * Returns the value as int, or null when missing. Letter-prefixed IDs are tolerated.
     *
     * @param array<string, mixed> $data
     */
    protected static function intOrNull(array $data, string $key): ?int
    {
        if (!array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '') {
            return null;
        }
        $value = $data[$key];
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value)) {
            return IdNormalizer::toInt($value);
        }
        if (is_numeric($value)) {
            return (int) $value;
        }
        return null;
    }

    /**
     * Returns the value as float, or null when missing.
     *
     * @param array<string, mixed> $data
     */
    protected static function floatOrNull(array $data, string $key): ?float
    {
        if (!array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '') {
            return null;
        }
        return is_numeric($data[$key]) ? (float) $data[$key] : null;
    }

    /**
     * Returns the value as bool, or null when missing. Strings "true"/"false" are honoured.
     *
     * @param array<string, mixed> $data
     */
    protected static function boolOrNull(array $data, string $key): ?bool
    {
        if (!array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }
        $value = $data[$key];
        if (is_bool($value)) {
            return $value;
        }
        if (is_string($value)) {
            $lower = strtolower($value);
            if ($lower === 'true')  return true;
            if ($lower === 'false') return false;
        }
        if (is_int($value)) {
            return $value === 1;
        }
        return null;
    }

    /**
     * Returns the value as DateTimeImmutable, or null when missing / unparseable.
     *
     * @param array<string, mixed> $data
     */
    protected static function dateOrNull(array $data, string $key): ?DateTimeImmutable
    {
        $raw = self::stringOrNull($data, $key);
        if ($raw === null) {
            return null;
        }
        try {
            return DateFormatter::parse($raw);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Returns the value at `$key` as a string-keyed map. Non-string keys are
     * dropped; a non-array value returns the default (empty map).
     *
     * Use this for fields documented as flat key/value objects — `CustomField`,
     * `Communication`, etc. — so callers get a type the static analyser can
     * reason about rather than the permissive `array<int|string, mixed>`.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected static function stringKeyedMap(array $data, string $key): array
    {
        $value = $data[$key] ?? null;
        if (!is_array($value)) {
            return [];
        }
        $out = [];
        foreach ($value as $k => $v) {
            if (is_string($k)) {
                $out[$k] = $v;
            }
        }
        return $out;
    }

    /**
     * Like {@see stringKeyedMap()} but coerces values to strings — used for the
     * `Communication` object which is always `{channelName: string}` on the wire.
     *
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    protected static function stringKeyedStringMap(array $data, string $key): array
    {
        $out = [];
        foreach (self::stringKeyedMap($data, $key) as $k => $v) {
            if (is_scalar($v)) {
                $out[$k] = (string) $v;
            }
        }
        return $out;
    }

    /**
     * Returns the value at `$key` as a numerically-indexed list.
     * Use this for fields documented as arrays such as `Users` / `Items`.
     *
     * @param array<string, mixed> $data
     * @return list<mixed>
     */
    protected static function listOrEmpty(array $data, string $key): array
    {
        $value = $data[$key] ?? null;
        if (!is_array($value)) {
            return [];
        }
        return array_values($value);
    }

    /**
     * Returns the value as array, or null.
     *
     * @param array<string, mixed> $data
     * @return array<int|string, mixed>|null
     */
    protected static function arrayOrNull(array $data, string $key): ?array
    {
        /** @var array<int|string, mixed>|null */
        return isset($data[$key]) && is_array($data[$key]) ? $data[$key] : null;
    }

    /**
     * Returns the value as list of strings, or null.
     *
     * @param array<string, mixed> $data
     * @return list<string>|null
     */
    protected static function stringListOrNull(array $data, string $key): ?array
    {
        $arr = self::arrayOrNull($data, $key);
        if ($arr === null) {
            return null;
        }
        return array_values(array_filter(
            array_map(static fn($v) => is_scalar($v) ? (string) $v : null, $arr),
            static fn($v) => $v !== null && $v !== '',
        ));
    }

    /**
     * Builds an outgoing payload with the given fields, omitting null values
     * and converting DateTime instances to the D&P wire format.
     *
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    protected static function filterOutgoing(array $fields): array
    {
        $out = [];
        foreach ($fields as $key => $value) {
            if ($value === null) {
                continue;
            }
            if ($value instanceof DateTimeInterface) {
                $out[$key] = DateFormatter::format($value);
                continue;
            }
            if ($value instanceof self) {
                $out[$key] = $value->toArray();
                continue;
            }
            $out[$key] = $value;
        }
        return $out;
    }
}
