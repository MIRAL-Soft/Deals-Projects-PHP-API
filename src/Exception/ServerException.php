<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Exception;

/**
 * Raised on HTTP 5xx after all retries have been exhausted.
 */
final class ServerException extends DealsAndProjectsApiException
{
}
