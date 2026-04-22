<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Exception;

use RuntimeException;
use Throwable;

/**
 * Base exception for every failure raised by the Deals & Projects API client.
 *
 * Catch this single type to handle any library failure uniformly:
 *
 * ```php
 * try {
 *     $project = $client->projects()->find(42);
 * } catch (DealsAndProjectsApiException $e) {
 *     $e->getStatusCode();   // e.g. 404
 *     $e->getRequestUrl();   // full URL that was called
 *     $e->getResponseBody(); // raw body (credentials are never included)
 * }
 * ```
 */
class DealsAndProjectsApiException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly int $statusCode = 0,
        private readonly string $requestUrl = '',
        private readonly string $responseBody = '',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    /** HTTP status returned by the server, or 0 on transport failures. */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /** Full URL of the request that triggered the exception. */
    public function getRequestUrl(): string
    {
        return $this->requestUrl;
    }

    /** Raw response body verbatim — never contains request credentials. */
    public function getResponseBody(): string
    {
        return $this->responseBody;
    }
}
