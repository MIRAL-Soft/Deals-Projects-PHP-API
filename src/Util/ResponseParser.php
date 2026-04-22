<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Util;

use miralsoft\dealsandprojects\api\Exception\AuthenticationException;
use miralsoft\dealsandprojects\api\Exception\DealsAndProjectsApiException;
use miralsoft\dealsandprojects\api\Exception\NotFoundException;
use miralsoft\dealsandprojects\api\Exception\RateLimitException;
use miralsoft\dealsandprojects\api\Exception\ServerException;
use miralsoft\dealsandprojects\api\Exception\ValidationException;
use Psr\Http\Message\ResponseInterface;

/**
 * Converts raw Guzzle responses into PHP arrays or throws typed exceptions.
 *
 * Internal utility; consumers interact with the resource classes, not this.
 *
 * The Deals & Projects API returns either:
 *   - a bare JSON array for list endpoints ("[{…}, {…}]"),
 *   - a bare JSON object for single-resource endpoints ("{…}"), or
 *   - a bare JSON scalar (string / number) for some POST endpoints that
 *     return just an identifier (e.g. /api/mixed → "C28401433").
 *
 * To give resource classes a uniform surface, scalar bodies are wrapped as
 * `['Id' => <scalar>]` so callers can always read `$response['Id']`.
 */
final class ResponseParser
{
    /**
     * Upper bound for what we accept as a bare-scalar identifier body.
     * Deals & Projects IDs observed in the wild never exceed this length.
     */
    private const int MAX_BARE_ID_LENGTH = 64;

    /**
     * Regex for the shape of a Deals & Projects identifier. Letter prefixes
     * (`C`, `P`), underscore-separated subsystems (`Document_123`) and plain
     * numeric IDs all match. Enforced when the server returns a bare body so
     * that an HTML error page or proxy maintenance banner is NOT silently
     * promoted to a newly-created record ID.
     */
    private const string ID_PATTERN = '/^[A-Za-z0-9_\-]{1,' . self::MAX_BARE_ID_LENGTH . '}$/';

    /**
     * Parses a successful response body.
     *
     * @return array<int|string, mixed>
     * @throws DealsAndProjectsApiException when the body cannot be decoded.
     */
    public static function parse(ResponseInterface $response, string $requestUrl = ''): array
    {
        $body = (string) $response->getBody();

        if ($body === '' || $body === 'null') {
            return [];
        }

        $decoded = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            // Some D&P POST endpoints return an un-quoted bare identifier.
            // Require the body to look like an ID before wrapping — a proxy
            // serving an HTML error page with HTTP 200 must not be accepted
            // as "your new record was created with ID '<html>...'".
            $trimmed = trim($body);
            if ($trimmed !== '' && preg_match(self::ID_PATTERN, $trimmed) === 1) {
                return ['Id' => $trimmed];
            }
            throw new DealsAndProjectsApiException(
                message:      'Deals & Projects API returned a body that is neither JSON nor a bare identifier.',
                statusCode:   $response->getStatusCode(),
                requestUrl:   $requestUrl,
                responseBody: mb_substr($body, 0, 500),
            );
        }

        if (is_array($decoded)) {
            return $decoded;
        }

        if (is_scalar($decoded)) {
            // JSON-encoded scalars are already trustworthy (the server is telling
            // us "this is the ID"); still sanity-check the shape for strings.
            if (is_string($decoded) && preg_match(self::ID_PATTERN, $decoded) !== 1) {
                throw new DealsAndProjectsApiException(
                    message:      'Deals & Projects API returned a JSON string that does not look like an identifier.',
                    statusCode:   $response->getStatusCode(),
                    requestUrl:   $requestUrl,
                    responseBody: mb_substr($body, 0, 500),
                );
            }
            return ['Id' => $decoded];
        }

        throw new DealsAndProjectsApiException(
            message:      'Deals & Projects API returned an unexpected response type.',
            statusCode:   $response->getStatusCode(),
            requestUrl:   $requestUrl,
            responseBody: mb_substr($body, 0, 500),
        );
    }

    /**
     * Maps an HTTP error response to the correct typed exception and throws.
     *
     * @param array<string, string[]> $responseHeaders
     * @throws DealsAndProjectsApiException always.
     */
    public static function throw(
        int    $statusCode,
        string $responseBody,
        string $requestUrl,
        array  $responseHeaders = [],
    ): never {
        $message = self::extractMessage($responseBody) ?? "HTTP {$statusCode} from Deals & Projects API.";

        $args = [
            'message'      => $message,
            'statusCode'   => $statusCode,
            'requestUrl'   => $requestUrl,
            'responseBody' => $responseBody,
        ];

        throw match (true) {
            $statusCode === 401,
            $statusCode === 403                     => new AuthenticationException(...$args),
            $statusCode === 404                     => new NotFoundException(...$args),
            $statusCode === 429                     => new RateLimitException(...$args),
            $statusCode >= 400 && $statusCode < 500 => new ValidationException(...$args),
            $statusCode >= 500                      => new ServerException(...$args),
            default                                 => new DealsAndProjectsApiException(...$args),
        };
    }

    /**
     * Best-effort extraction of a human-readable message from an error body.
     * The D&P API has no documented error envelope, so we probe the conventional
     * `message` / `error` / `Message` fields. Control characters are stripped
     * because the message flows into exceptions that downstream consumers may
     * render unescaped in logs, status pages, admin UIs, etc.
     */
    private static function extractMessage(string $body): ?string
    {
        if ($body === '') {
            return null;
        }
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return self::sanitiseMessage($body);
        }
        foreach (['message', 'Message', 'error', 'Error', 'ExceptionMessage'] as $key) {
            if (isset($decoded[$key]) && is_scalar($decoded[$key])) {
                return self::sanitiseMessage((string) $decoded[$key]);
            }
        }
        return null;
    }

    /**
     * Removes ASCII / Unicode control characters and caps the length of a raw
     * message pulled from a server body before it becomes part of an exception.
     *
     * Line breaks (CR, LF) are also collapsed to spaces — a multi-line server
     * message that rolls through a single-line log format could otherwise be
     * mistaken for several distinct log entries (log forging).
     */
    private static function sanitiseMessage(string $raw): ?string
    {
        // Drop every C0 / C1 control character *including* CR / LF / TAB.
        $cleaned = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $raw);
        $cleaned = $cleaned !== null ? trim($cleaned) : trim($raw);
        if ($cleaned === '') {
            return null;
        }
        // Collapse runs of whitespace the sanitiser just introduced.
        $cleaned = preg_replace('/ {2,}/', ' ', $cleaned) ?? $cleaned;
        return mb_substr($cleaned, 0, 500);
    }
}
