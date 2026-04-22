<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Client;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use miralsoft\dealsandprojects\api\Config\DealsAndProjectsConfig;
use miralsoft\dealsandprojects\api\Exception\DealsAndProjectsApiException;
use miralsoft\dealsandprojects\api\Util\ResponseParser;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Low-level HTTP client wrapping Guzzle for Deals & Projects API communication.
 *
 * Responsibilities:
 *   - Inject Basic-auth credentials on every request.
 *   - Enforce TLS (verify=true, refuse plain-HTTP redirects).
 *   - Delegate retryable failures (429 / 5xx) to {@see RateLimiter} — for
 *     idempotent verbs only. POSTs never retry so a server that processed the
 *     first attempt can't be nudged into creating a duplicate.
 *   - Convert response bodies to PHP arrays via {@see ResponseParser}.
 *   - Log method, URL, status and duration (no bodies — credentials stay out
 *     of the log stream).
 *
 * Internal use only: consumers should talk to resource classes, not this.
 */
final class HttpClient implements HttpClientInterface
{
    /**
     * User-Agent for API requests. Helps Deals & Projects identify traffic
     * originating from this library in their access logs.
     */
    private const string USER_AGENT = 'miralsoft-dealsandprojects-php/1.0';

    private readonly GuzzleClient $guzzle;
    private readonly LoggerInterface $logger;

    public function __construct(
        private readonly DealsAndProjectsConfig $config,
        ?GuzzleClient    $guzzle = null,
        ?LoggerInterface $logger = null,
    ) {
        $this->logger = $logger ?? new NullLogger();
        $this->guzzle = $guzzle ?? new GuzzleClient([
            'timeout'         => $config->getTimeout(),
            'connect_timeout' => $config->getConnectTimeout(),
            'http_errors'     => false,  // Errors are handled below, not via Guzzle exceptions.
            'verify'          => true,   // TLS certificate verification is non-negotiable.
            'allow_redirects' => [
                'max'       => 5,
                'strict'    => true,      // Do not downgrade POST/PUT to GET on redirect.
                'protocols' => ['https'], // Reject redirects to plain HTTP outright.
            ],
        ]);
    }

    // -------------------------------------------------------------------------
    // HTTP verbs (HttpClientInterface)
    // -------------------------------------------------------------------------

    public function get(string $path): array
    {
        $url      = $this->buildUrl($path);
        $start    = hrtime(true);
        $response = $this->withRetry(fn() => $this->guzzle->get($url, $this->requestOptions()));
        $this->logResponse('GET', $url, $response, $start);
        $this->throwIfError($response, $url);

        return ResponseParser::parse($response, $url);
    }

    public function post(string $path, array $data = []): array
    {
        $url      = $this->buildUrl($path);
        $start    = hrtime(true);
        // POST is intentionally NOT wrapped with retry — see class docblock.
        $response = $this->executeSafely(
            fn() => $this->guzzle->post($url, $this->requestOptions(['json' => $data])),
        );
        $this->logResponse('POST', $url, $response, $start);
        $this->throwIfError($response, $url);

        return ResponseParser::parse($response, $url);
    }

    public function put(string $path, array $data = []): array
    {
        $url      = $this->buildUrl($path);
        $start    = hrtime(true);
        $response = $this->withRetry(
            fn() => $this->guzzle->put($url, $this->requestOptions(['json' => $data])),
        );
        $this->logResponse('PUT', $url, $response, $start);
        $this->throwIfError($response, $url);

        return ResponseParser::parse($response, $url);
    }

    public function postMultipart(
        string $path,
        array $fields,
        string $filePath,
        string $fileField = 'file',
    ): array {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new DealsAndProjectsApiException(
                message:    "Upload file not found or not readable: {$filePath}",
                requestUrl: $this->buildUrl($path),
            );
        }

        $multipart = [];
        foreach ($fields as $name => $value) {
            if ($value === null) {
                continue;
            }
            // Guzzle multipart requires string contents; cast booleans/numerics.
            $multipart[] = [
                'name'     => $name,
                'contents' => is_bool($value) ? ($value ? 'true' : 'false') : (string) $value,
            ];
        }
        $stream = fopen($filePath, 'rb');
        if ($stream === false) {
            throw new DealsAndProjectsApiException(
                message:    "Unable to open upload file: {$filePath}",
                requestUrl: $this->buildUrl($path),
            );
        }
        $multipart[] = [
            'name'     => $fileField,
            'contents' => $stream,
            'filename' => basename($filePath),
        ];

        $url   = $this->buildUrl($path);
        $start = hrtime(true);

        // Wrap the request in try/finally so the file handle is released even
        // if Guzzle aborts before consuming the stream (connect error, immediate
        // 4xx/5xx etc.). On the happy path Guzzle closes the stream itself; the
        // fclose() is then a no-op because is_resource() returns false.
        try {
            $response = $this->executeSafely(
                fn() => $this->guzzle->post(
                    $url,
                    $this->requestOptions(['multipart' => $multipart], jsonContentType: false),
                ),
            );
            $this->logResponse('POST(multipart)', $url, $response, $start);
            $this->throwIfError($response, $url);

            return ResponseParser::parse($response, $url);
        } finally {
            if (is_resource($stream)) {
                @fclose($stream);
            }
        }
    }

    // -------------------------------------------------------------------------
    // Internals
    // -------------------------------------------------------------------------

    /**
     * Builds Guzzle request options, injecting the auth header every time.
     *
     * @param array<string, mixed> $extra
     * @return array<string, mixed>
     */
    private function requestOptions(array $extra = [], bool $jsonContentType = true): array
    {
        $headers = [
            'Authorization' => $this->config->getAuthorizationHeader(),
            'Accept'        => 'application/json',
            'User-Agent'    => self::USER_AGENT,
        ];
        if ($jsonContentType) {
            $headers['Content-Type'] = 'application/json';
        }

        // Per-request http_errors=false so the HttpClient behaves consistently
        // even when a caller supplies their own preconfigured GuzzleClient.
        return array_merge([
            'headers'     => $headers,
            'http_errors' => false,
        ], $extra);
    }

    private function buildUrl(string $path): string
    {
        return rtrim($this->config->getBaseUrl(), '/') . '/' . ltrim($path, '/');
    }

    /**
     * Executes a Guzzle callable with retry on 429 / 5xx.
     */
    private function withRetry(callable $callable): ResponseInterface
    {
        $limiter = new RateLimiter($this->config->getMaxRetries());
        return $this->executeSafely(fn() => $limiter->execute($callable));
    }

    /**
     * Catches Guzzle transport failures and re-throws them as library exceptions.
     *
     * Intentionally does NOT forward the Guzzle exception as `previous`: Guzzle's
     * native exception message and string cast embed the full request URI and —
     * depending on middleware — can serialise request objects that include the
     * Authorization header. Loggers that walk the exception chain (Monolog's
     * IntrospectionProcessor, Sentry, etc.) would then pick those up and leak
     * credentials. We carry only the error class name and Guzzle's numeric code
     * for diagnostics.
     */
    private function executeSafely(callable $callable): ResponseInterface
    {
        try {
            return $callable();
        } catch (ConnectException $e) {
            throw new DealsAndProjectsApiException(
                message: sprintf(
                    'Connection to Deals & Projects API failed (%s, code %d). Check network and base URL.',
                    $e::class,
                    $e->getCode(),
                ),
            );
        } catch (RequestException $e) {
            throw new DealsAndProjectsApiException(
                message: sprintf(
                    'HTTP request to Deals & Projects API failed (%s, code %d).',
                    $e::class,
                    $e->getCode(),
                ),
            );
        }
    }

    private function throwIfError(ResponseInterface $response, string $url): void
    {
        if ($response->getStatusCode() >= 400) {
            ResponseParser::throw(
                statusCode:      $response->getStatusCode(),
                responseBody:    (string) $response->getBody(),
                requestUrl:      $url,
                responseHeaders: $response->getHeaders(),
            );
        }
    }

    private function logResponse(string $method, string $url, ResponseInterface $response, int $start): void
    {
        $ms = (int) ((hrtime(true) - $start) / 1_000_000);
        $this->logger->info("{$method} {$url} → {$response->getStatusCode()} ({$ms} ms)");
    }
}
