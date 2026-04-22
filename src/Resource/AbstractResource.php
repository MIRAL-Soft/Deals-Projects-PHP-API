<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Resource;

use Generator;
use miralsoft\dealsandprojects\api\Client\HttpClientInterface;
use miralsoft\dealsandprojects\api\DTO\AbstractDTO;
use miralsoft\dealsandprojects\api\Exception\NotFoundException;
use miralsoft\dealsandprojects\api\Query\QueryBuilder;

/**
 * Base class for resource handlers.
 *
 * Unlike a monolithic CRUD base, this abstract provides only the shared
 * plumbing (HTTP access, pagination helpers, hydration). Concrete resource
 * classes declare exactly the methods their endpoint supports — {@see find},
 * {@see list}, {@see create}, {@see update}, {@see upload} — by calling the
 * protected helpers below. This keeps the public surface honest: autocomplete
 * only shows operations that are documented to work.
 *
 * @template TDto of AbstractDTO
 */
abstract class AbstractResource
{
    /**
     * Hard cap for {@see paginateAll()} — prevents infinite loops if the server
     * ever returns a full page forever. 200 pages × 100 rows = 20 000 records
     * is well past the practical ceiling for any D&P install.
     */
    protected const int PAGINATION_HARD_CAP = 200;

    /**
     * Default page size when the caller does not set `Take` on the query.
     * Matches the server-side default (Take=50) so behaviour is predictable.
     */
    protected const int DEFAULT_PAGE_SIZE = 50;

    public function __construct(
        protected readonly HttpClientInterface $http,
    ) {}

    // -------------------------------------------------------------------------
    // URL helpers
    // -------------------------------------------------------------------------

    /**
     * Sanitises and URL-encodes a single path segment.
     *
     * Rejects empty strings, path separators, and ".." to eliminate any chance of a
     * server-supplied ID (e.g. one retrieved via GET and fed back into a write call)
     * traversing out of its resource endpoint. Letter-prefixed identifiers and
     * numeric IDs pass through unchanged (aside from percent-encoding).
     */
    protected function pathSegment(int|string $id): string
    {
        $raw = (string) $id;
        if ($raw === '' || str_contains($raw, '/') || str_contains($raw, '\\') || $raw === '..') {
            throw new \InvalidArgumentException("Invalid resource identifier: '{$raw}'.");
        }
        return rawurlencode($raw);
    }

    // -------------------------------------------------------------------------
    // Fetch helpers for concrete subclasses
    // -------------------------------------------------------------------------

    /**
     * Fetches a single record and hydrates it, mapping HTTP 404 to NotFoundException.
     *
     * @param class-string<TDto> $dtoClass
     * @return TDto
     */
    protected function fetchOne(string $path, string $dtoClass): AbstractDTO
    {
        $response = $this->http->get($path);

        if ($response === []) {
            throw new NotFoundException(
                message:    "Record not found at {$path}.",
                statusCode: 404,
                requestUrl: $path,
            );
        }

        /** @var array<string, mixed> $response  — single-record endpoints return an object. */
        /** @var TDto */
        return $dtoClass::fromArray($response);
    }

    /**
     * Fetches a list endpoint (bare JSON array response) and hydrates every item.
     *
     * @param class-string<TDto> $dtoClass
     * @return list<TDto>
     */
    protected function fetchList(string $path, string $dtoClass): array
    {
        $response = $this->http->get($path);

        // The API returns a bare array for list endpoints — numeric keys.
        // If we got an associative array instead (shouldn't happen, but we're
        // defensive), wrap it so the caller still gets a one-item list.
        if ($response === []) {
            return [];
        }

        $items = array_is_list($response) ? $response : [$response];
        $dtos  = [];

        foreach ($items as $row) {
            if (is_array($row)) {
                /** @var array<string, mixed> $row */
                $dtos[] = $dtoClass::fromArray($row);
            }
        }
        return $dtos;
    }

    /**
     * Iterates a list endpoint page by page, yielding one DTO at a time.
     *
     * The server returns no total count, so the iterator stops only when a page
     * comes back empty. Terminating earlier on `count < pageSize` would under-fetch
     * if the server silently caps Take (a lower server-side limit would look like
     * "end of data" on the first page). A hard cap at {@see PAGINATION_HARD_CAP}
     * pages guards against servers that never return an empty page.
     *
     * The per-page offset is advanced by the actual number of items received, not
     * by the requested page size — this stays correct even when the server hands
     * back a smaller page than asked.
     *
     * @param class-string<TDto> $dtoClass
     * @return Generator<int, TDto, void, void>
     */
    protected function paginateAll(
        string $basePath,
        string $dtoClass,
        ?QueryBuilder $query = null,
    ): Generator {
        $query    = $query ? clone $query : new QueryBuilder();
        $pageSize = $query->getTake() ?? self::DEFAULT_PAGE_SIZE;
        $offset   = $query->getSkip();

        for ($page = 0; $page < self::PAGINATION_HARD_CAP; $page++) {
            $pageQuery = (clone $query)->skip($offset)->take($pageSize);
            $items     = $this->fetchList($basePath . $pageQuery->build(), $dtoClass);

            $received = count($items);
            if ($received === 0) {
                return;
            }

            foreach ($items as $item) {
                yield $item;
            }

            $offset += $received;
        }
    }

    /**
     * Performs a POST and hydrates the response.
     *
     * @param class-string<TDto> $dtoClass
     * @param array<string, mixed> $data
     * @return TDto
     */
    protected function postAndHydrate(string $path, array $data, string $dtoClass): AbstractDTO
    {
        $response = $this->http->post($path, $data);
        /** @var array<string, mixed> $response  Single-record POST responses are always objects. */
        return $dtoClass::fromArray($response);
    }

    /**
     * Performs a PUT and hydrates the response.
     *
     * @param class-string<TDto> $dtoClass
     * @param array<string, mixed> $data
     * @return TDto
     */
    protected function putAndHydrate(string $path, array $data, string $dtoClass): AbstractDTO
    {
        $response = $this->http->put($path, $data);
        /** @var array<string, mixed> $response  Single-record PUT responses are always objects. */
        return $dtoClass::fromArray($response);
    }
}
