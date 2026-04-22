<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Client;

use miralsoft\dealsandprojects\api\Exception\RateLimitException;
use miralsoft\dealsandprojects\api\Exception\ServerException;
use Psr\Http\Message\ResponseInterface;

/**
 * Wraps API callables with retry logic for HTTP 429 and 5xx responses.
 *
 * The Deals & Projects API does not publish rate limits, but the limiter
 * handles Retry-After headers when the server sends them, and otherwise falls
 * back to exponential backoff with jitter to avoid synchronised retry storms.
 *
 * POST requests are NOT routed through this class — creating a record twice is
 * generally worse than surfacing a transient error. Only idempotent verbs
 * (GET, PUT) are retried.
 *
 * ```php
 * $limiter = new RateLimiter(maxRetries: 3, baseDelayMs: 1000);
 * $response = $limiter->execute(fn() => $guzzle->get('…'));
 * ```
 */
final class RateLimiter
{
    /** Hard cap on any single delay (5 minutes). */
    private const int MAX_DELAY_MS = 300_000;

    public function __construct(
        private readonly int $maxRetries  = 3,
        private readonly int $baseDelayMs = 1_000,
    ) {}

    /**
     * Runs a Guzzle callable with retries on 429 / 5xx.
     *
     * @param callable(): ResponseInterface $callable
     * @throws RateLimitException when 429 persists after all retries.
     * @throws ServerException    when 5xx persists after all retries.
     */
    public function execute(callable $callable): ResponseInterface
    {
        $attempt = 0;

        while (true) {
            $response   = $callable();
            $statusCode = $response->getStatusCode();

            // Non-retryable outcome (success or client error other than 429): return.
            if ($statusCode !== 429 && $statusCode < 500) {
                return $response;
            }

            if ($attempt >= $this->maxRetries) {
                if ($statusCode === 429) {
                    throw new RateLimitException(
                        message:    "Rate limit exceeded after {$this->maxRetries} retries.",
                        statusCode: $statusCode,
                    );
                }
                throw new ServerException(
                    message:    "Server error {$statusCode} after {$this->maxRetries} retries.",
                    statusCode: $statusCode,
                );
            }

            usleep($this->resolveDelayMs($response, $attempt) * 1_000);
            $attempt++;
        }
    }

    /**
     * Picks the next delay in milliseconds.
     *
     * Priority order (per RFC 7231 §7.1.3):
     *   1. Retry-After as delta-seconds (integer).
     *   2. Retry-After as HTTP-date (e.g. "Wed, 21 Oct 2026 07:28:00 GMT").
     *   3. Exponential backoff with ±25 % jitter to spread retry storms.
     *
     * Negative / malformed values fall back to backoff rather than sleeping
     * forever, and every branch is capped at {@see MAX_DELAY_MS}.
     */
    private function resolveDelayMs(ResponseInterface $response, int $attempt): int
    {
        $retryAfter = $response->getHeaderLine('Retry-After');

        if ($retryAfter !== '') {
            if (is_numeric($retryAfter)) {
                // Guard against a malicious/buggy server sending negative values.
                return max(0, min((int) $retryAfter * 1_000, self::MAX_DELAY_MS));
            }
            // HTTP-date form — try to parse, fall through to backoff on failure.
            $timestamp = strtotime($retryAfter);
            if ($timestamp !== false) {
                $deltaMs = ($timestamp - time()) * 1_000;
                return (int) max(0, min($deltaMs, self::MAX_DELAY_MS));
            }
        }

        // `2 ** $attempt` returns float under PHPStan's narrow reading; cast the base
        // back to int so the final return type is unambiguous.
        $base   = (int) ($this->baseDelayMs * (2 ** $attempt));
        $jitter = (int) ($base * 0.25);
        // Jitter in [-25%, +25%] around the exponential base.
        $delay  = $base + random_int(-$jitter, $jitter);

        return (int) min(max(0, $delay), self::MAX_DELAY_MS);
    }
}
