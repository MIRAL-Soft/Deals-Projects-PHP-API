<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Exception;

/**
 * Raised on HTTP 429 after all retries have been exhausted.
 *
 * The client retries 429 responses automatically on idempotent verbs (GET, PUT)
 * while honouring the Retry-After header. POST requests are not retried to
 * avoid duplicate records.
 */
final class RateLimitException extends DealsAndProjectsApiException
{
}
