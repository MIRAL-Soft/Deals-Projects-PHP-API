<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Exception;

/**
 * Raised on HTTP 404 — the requested record does not exist.
 */
final class NotFoundException extends DealsAndProjectsApiException
{
}
