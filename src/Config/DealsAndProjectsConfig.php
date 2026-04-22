<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Config;

use InvalidArgumentException;
use SensitiveParameter;

/**
 * Immutable configuration for the Deals & Projects API client.
 *
 * Single source of truth for connection parameters. Pass one instance to
 * {@see \miralsoft\dealsandprojects\api\Client\DealsAndProjectsClient}.
 *
 * ```php
 * // Direct construction
 * $config = new DealsAndProjectsConfig(
 *     email:  'admin@example.com',
 *     apiKey: getenv('DAP_API_KEY'),
 * );
 *
 * // From environment variables (DAP_API_EMAIL, DAP_API_KEY, …)
 * $config = DealsAndProjectsConfig::fromEnv();
 *
 * // From an associative array
 * $config = DealsAndProjectsConfig::fromArray([
 *     'email'  => 'admin@example.com',
 *     'apiKey' => '…',
 * ]);
 * ```
 */
final class DealsAndProjectsConfig
{
    /** Default Deals & Projects REST API base URL. */
    public const string DEFAULT_BASE_URL = 'https://api.dealsandprojects.com';

    /** Default request timeout in seconds. */
    private const int DEFAULT_TIMEOUT = 30;

    /** Default connection timeout in seconds. */
    private const int DEFAULT_CONNECT_TIMEOUT = 10;

    /** Default number of retry attempts for 429 / 5xx responses on idempotent requests. */
    private const int DEFAULT_MAX_RETRIES = 3;

    /** Loose e-mail guard — the server is the authority, we just want to block obvious header-injection. */
    private const string EMAIL_PATTERN = '/^[^\s"\'\r\n:]+@[^\s"\'\r\n:]+$/';

    private readonly string $email;
    private readonly string $apiKey;
    private readonly string $baseUrl;

    public function __construct(
        string $email,
        #[SensitiveParameter] string $apiKey,
        string $baseUrl = self::DEFAULT_BASE_URL,
        private readonly int $timeout        = self::DEFAULT_TIMEOUT,
        private readonly int $connectTimeout = self::DEFAULT_CONNECT_TIMEOUT,
        private readonly int $maxRetries     = self::DEFAULT_MAX_RETRIES,
    ) {
        $email   = trim($email);
        $apiKey  = trim($apiKey);
        $baseUrl = rtrim(trim($baseUrl), '/');

        if ($email === '') {
            throw new InvalidArgumentException('DealsAndProjectsConfig: email must not be empty.');
        }
        if (!preg_match(self::EMAIL_PATTERN, $email)) {
            throw new InvalidArgumentException('DealsAndProjectsConfig: email appears malformed.');
        }
        if ($apiKey === '') {
            throw new InvalidArgumentException('DealsAndProjectsConfig: apiKey must not be empty.');
        }
        // Guard against credential header injection via newlines.
        if (str_contains($apiKey, "\n") || str_contains($apiKey, "\r")) {
            throw new InvalidArgumentException('DealsAndProjectsConfig: apiKey must not contain line breaks.');
        }
        if ($baseUrl === '') {
            throw new InvalidArgumentException('DealsAndProjectsConfig: baseUrl must not be empty.');
        }
        // Enforce HTTPS at config time — prevents accidental plain-HTTP calls that would leak credentials.
        if (!str_starts_with($baseUrl, 'https://')) {
            throw new InvalidArgumentException('DealsAndProjectsConfig: baseUrl must use HTTPS.');
        }
        if ($timeout <= 0) {
            throw new InvalidArgumentException('DealsAndProjectsConfig: timeout must be greater than 0.');
        }
        if ($connectTimeout <= 0) {
            throw new InvalidArgumentException('DealsAndProjectsConfig: connectTimeout must be greater than 0.');
        }
        if ($maxRetries < 0) {
            throw new InvalidArgumentException('DealsAndProjectsConfig: maxRetries must not be negative.');
        }

        $this->email   = $email;
        $this->apiKey  = $apiKey;
        $this->baseUrl = $baseUrl;
    }

    // -------------------------------------------------------------------------
    // Factory methods
    // -------------------------------------------------------------------------

    /**
     * Creates a config instance from environment variables.
     *
     * Required:
     *   DAP_API_EMAIL     — administrator email
     *   DAP_API_KEY       — API key (see {@see https://api.dealsandprojects.com/Login/GetApiKey})
     *
     * Optional:
     *   DAP_API_BASE_URL  — defaults to "https://api.dealsandprojects.com"
     *   DAP_TIMEOUT       — request timeout in seconds (default: 30)
     *   DAP_CONNECT_TIMEOUT — connect timeout in seconds (default: 10)
     *   DAP_MAX_RETRIES   — retry attempts (default: 3)
     *
     * @throws InvalidArgumentException when required variables are missing.
     */
    public static function fromEnv(): self
    {
        $email  = getenv('DAP_API_EMAIL') ?: '';
        $apiKey = getenv('DAP_API_KEY')   ?: '';

        if ($email === '') {
            throw new InvalidArgumentException('Environment variable DAP_API_EMAIL is not set.');
        }
        if ($apiKey === '') {
            throw new InvalidArgumentException('Environment variable DAP_API_KEY is not set.');
        }

        return new self(
            email:          $email,
            apiKey:         $apiKey,
            baseUrl:        getenv('DAP_API_BASE_URL') ?: self::DEFAULT_BASE_URL,
            timeout:        (int) (getenv('DAP_TIMEOUT')         ?: self::DEFAULT_TIMEOUT),
            connectTimeout: (int) (getenv('DAP_CONNECT_TIMEOUT') ?: self::DEFAULT_CONNECT_TIMEOUT),
            maxRetries:     (int) (getenv('DAP_MAX_RETRIES')     ?: self::DEFAULT_MAX_RETRIES),
        );
    }

    /**
     * Creates a config instance from an associative array.
     *
     * @param array<string, mixed> $data
     * @throws InvalidArgumentException when required keys are missing.
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['email']) || trim((string) $data['email']) === '') {
            throw new InvalidArgumentException("DealsAndProjectsConfig::fromArray() requires key 'email'.");
        }
        if (!isset($data['apiKey']) || trim((string) $data['apiKey']) === '') {
            throw new InvalidArgumentException("DealsAndProjectsConfig::fromArray() requires key 'apiKey'.");
        }

        return new self(
            email:          (string) $data['email'],
            apiKey:         (string) $data['apiKey'],
            baseUrl:        (string) ($data['baseUrl']        ?? self::DEFAULT_BASE_URL),
            timeout:        (int)    ($data['timeout']        ?? self::DEFAULT_TIMEOUT),
            connectTimeout: (int)    ($data['connectTimeout'] ?? self::DEFAULT_CONNECT_TIMEOUT),
            maxRetries:     (int)    ($data['maxRetries']     ?? self::DEFAULT_MAX_RETRIES),
        );
    }

    // -------------------------------------------------------------------------
    // Getters
    // -------------------------------------------------------------------------

    public function getEmail(): string          { return $this->email; }
    public function getApiKey(): string         { return $this->apiKey; }
    public function getBaseUrl(): string        { return $this->baseUrl; }
    public function getTimeout(): int           { return $this->timeout; }
    public function getConnectTimeout(): int    { return $this->connectTimeout; }
    public function getMaxRetries(): int        { return $this->maxRetries; }

    /**
     * Returns the Basic-auth header value ("Basic base64(email:apikey)").
     * Computed lazily so we never materialise it unless a request is actually made.
     */
    public function getAuthorizationHeader(): string
    {
        return 'Basic ' . base64_encode($this->email . ':' . $this->apiKey);
    }

    /**
     * Masks the API key when the config is var_dump()ed or print_r()ed.
     *
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return [
            'email'          => $this->email,
            'apiKey'         => '***REDACTED***',
            'baseUrl'        => $this->baseUrl,
            'timeout'        => (string) $this->timeout,
            'connectTimeout' => (string) $this->connectTimeout,
            'maxRetries'     => (string) $this->maxRetries,
        ];
    }
}
