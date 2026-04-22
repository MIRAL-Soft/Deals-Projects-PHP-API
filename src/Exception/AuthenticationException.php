<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Exception;

/**
 * Raised on HTTP 401 / 403 — credentials are missing, wrong, or the user
 * lacks API access in Deals & Projects.
 */
final class AuthenticationException extends DealsAndProjectsApiException
{
}
