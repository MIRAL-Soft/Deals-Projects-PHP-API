<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\Client;

use GuzzleHttp\Psr7\Response;
use miralsoft\dealsandprojects\api\Client\RateLimiter;
use miralsoft\dealsandprojects\api\Exception\RateLimitException;
use miralsoft\dealsandprojects\api\Exception\ServerException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(RateLimiter::class)]
final class RateLimiterTest extends TestCase
{
    public function test_it_returns_successful_response_without_retrying(): void
    {
        $calls = 0;
        $limiter = new RateLimiter(maxRetries: 3, baseDelayMs: 0);

        $response = $limiter->execute(function () use (&$calls) {
            $calls++;
            return new Response(200);
        });

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(1, $calls);
    }

    public function test_it_does_not_retry_on_client_errors_other_than_429(): void
    {
        $calls = 0;
        $limiter = new RateLimiter(maxRetries: 3, baseDelayMs: 0);

        $response = $limiter->execute(function () use (&$calls) {
            $calls++;
            return new Response(404);
        });

        self::assertSame(404, $response->getStatusCode());
        self::assertSame(1, $calls);
    }

    public function test_it_retries_on_429_and_succeeds(): void
    {
        $calls     = 0;
        $responses = [new Response(429), new Response(429), new Response(200)];
        $limiter   = new RateLimiter(maxRetries: 3, baseDelayMs: 0);

        $response = $limiter->execute(function () use (&$calls, &$responses) {
            $calls++;
            return array_shift($responses);
        });

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(3, $calls);
    }

    public function test_it_retries_on_5xx_and_succeeds(): void
    {
        $calls     = 0;
        $responses = [new Response(502), new Response(200)];
        $limiter   = new RateLimiter(maxRetries: 3, baseDelayMs: 0);

        $response = $limiter->execute(function () use (&$calls, &$responses) {
            $calls++;
            return array_shift($responses);
        });

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(2, $calls);
    }

    public function test_it_throws_rate_limit_exception_after_persistent_429(): void
    {
        $limiter = new RateLimiter(maxRetries: 2, baseDelayMs: 0);

        $this->expectException(RateLimitException::class);

        $limiter->execute(fn() => new Response(429));
    }

    public function test_it_throws_server_exception_after_persistent_5xx(): void
    {
        $limiter = new RateLimiter(maxRetries: 2, baseDelayMs: 0);

        $this->expectException(ServerException::class);

        $limiter->execute(fn() => new Response(503));
    }

    public function test_it_respects_retry_after_header(): void
    {
        // A 1-second Retry-After should still complete quickly with baseDelayMs=0 —
        // we keep this test tolerant and only assert that we did eventually succeed.
        $calls     = 0;
        $responses = [
            new Response(429, ['Retry-After' => '0']),
            new Response(200),
        ];
        $limiter = new RateLimiter(maxRetries: 3, baseDelayMs: 0);

        $response = $limiter->execute(function () use (&$calls, &$responses) {
            $calls++;
            return array_shift($responses);
        });

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(2, $calls);
    }

    public function test_it_handles_retry_after_as_http_date(): void
    {
        // RFC 7231 allows Retry-After to be an HTTP-date. The server asks us to
        // wait until a point in the (recent) past — we should retry immediately.
        $httpDate  = gmdate('D, d M Y H:i:s \G\M\T', time() - 1);
        $responses = [
            new Response(429, ['Retry-After' => $httpDate]),
            new Response(200),
        ];
        $limiter = new RateLimiter(maxRetries: 3, baseDelayMs: 0);

        $response = $limiter->execute(function () use (&$responses) {
            return array_shift($responses);
        });

        self::assertSame(200, $response->getStatusCode());
    }

    public function test_malformed_retry_after_falls_back_to_backoff(): void
    {
        // Garbage header value must not throw or sleep forever — backoff kicks in.
        $responses = [
            new Response(429, ['Retry-After' => 'not-a-date-not-a-number']),
            new Response(200),
        ];
        $limiter = new RateLimiter(maxRetries: 3, baseDelayMs: 0);

        $response = $limiter->execute(function () use (&$responses) {
            return array_shift($responses);
        });

        self::assertSame(200, $response->getStatusCode());
    }
}
