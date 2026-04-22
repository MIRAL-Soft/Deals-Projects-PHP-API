<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Query;

use DateTimeInterface;
use InvalidArgumentException;
use miralsoft\dealsandprojects\api\Util\DateFormatter;

/**
 * Base query builder for Deals & Projects list endpoints.
 *
 * The API supports two universal pagination parameters (`Skip`, `Take`) and
 * a handful of resource-specific filters. Concrete subclasses declare
 * typed setter methods for the filters their endpoint supports; this base
 * class handles pagination, raw-parameter storage, and URL-encoding.
 *
 * Builders are mutable for ergonomic chaining, but can be safely cloned:
 *
 * ```php
 * $base   = ContactQuery::new()->mainCategory('Kunde');
 * $page1  = (clone $base)->skip(0)->take(50);
 * $page2  = (clone $base)->skip(50)->take(50);
 * ```
 *
 * @phpstan-consistent-constructor
 */
class QueryBuilder
{
    /** Upper bound the server imposes on `Take` — values above this are rejected. */
    public const int MAX_TAKE = 100;

    /** @var array<string, int|float|bool|string> */
    protected array $params = [];

    public static function new(): static
    {
        // QueryBuilder has no constructor, and every subclass (ContactQuery, DealQuery, …)
        // is declared `final` without one either, so `new static()` always resolves to a
        // zero-argument constructor. PHPStan's generic "Unsafe usage of new static()" rule
        // can't see the final subclasses, so we suppress the warning here.
        /** @phpstan-ignore-next-line */
        return new static();
    }

    /**
     * Offset into the result set. Must be ≥ 0.
     */
    public function skip(int $n): static
    {
        if ($n < 0) {
            throw new InvalidArgumentException('QueryBuilder::skip(): value must be ≥ 0.');
        }
        $this->params['Skip'] = $n;
        return $this;
    }

    /**
     * Page size. The server caps this at {@see MAX_TAKE} — we enforce the same
     * cap client-side so callers get an immediate error rather than a silent
     * server-side truncation they then have to debug.
     */
    public function take(int $n): static
    {
        if ($n <= 0) {
            throw new InvalidArgumentException('QueryBuilder::take(): value must be > 0.');
        }
        if ($n > self::MAX_TAKE) {
            throw new InvalidArgumentException(
                sprintf('QueryBuilder::take(): value must be ≤ %d (server cap).', self::MAX_TAKE),
            );
        }
        $this->params['Take'] = $n;
        return $this;
    }

    public function getSkip(): int
    {
        return (int) ($this->params['Skip'] ?? 0);
    }

    public function getTake(): ?int
    {
        return isset($this->params['Take']) ? (int) $this->params['Take'] : null;
    }

    /**
     * Returns the raw parameter map — for debugging and for consumers that
     * want to merge or inspect the built query.
     *
     * @return array<string, scalar>
     */
    public function toArray(): array
    {
        return $this->params;
    }

    /**
     * Returns the query string (including the leading "?") or an empty string
     * when no parameters are set.
     */
    public function build(): string
    {
        if ($this->params === []) {
            return '';
        }
        return '?' . http_build_query($this->params, '', '&', PHP_QUERY_RFC3986);
    }

    // -------------------------------------------------------------------------
    // Helpers for subclasses
    // -------------------------------------------------------------------------

    /**
     * Stores a scalar filter, skipping null / empty values so callers can
     * thread optional parameters without conditionals.
     */
    protected function setIfNotNull(string $apiName, mixed $value): static
    {
        if ($value === null || $value === '') {
            return $this;
        }
        if ($value instanceof DateTimeInterface) {
            $formatted = DateFormatter::format($value);
            if ($formatted === null) {
                return $this;
            }
            $this->params[$apiName] = $formatted;
            return $this;
        }
        if (is_bool($value)) {
            // D&P expects the literal strings "true" / "false" in the query string.
            $this->params[$apiName] = $value ? 'true' : 'false';
            return $this;
        }
        if (!is_scalar($value)) {
            throw new InvalidArgumentException(
                "QueryBuilder: filter '{$apiName}' requires a scalar value, " . get_debug_type($value) . ' given.',
            );
        }
        $this->params[$apiName] = $value;
        return $this;
    }
}
