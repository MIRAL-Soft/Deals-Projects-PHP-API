<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Exception;

/**
 * Raised on HTTP 400 / 422 (and any other 4xx that is not auth, 404 or 429):
 * the payload failed server-side validation or a required field is missing.
 */
final class ValidationException extends DealsAndProjectsApiException
{
}
