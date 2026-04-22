<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\Config;

use InvalidArgumentException;
use miralsoft\dealsandprojects\api\Config\DealsAndProjectsConfig;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(DealsAndProjectsConfig::class)]
final class DealsAndProjectsConfigTest extends TestCase
{
    public function test_it_constructs_with_defaults(): void
    {
        $config = new DealsAndProjectsConfig('admin@example.com', 'secret-key');

        self::assertSame('admin@example.com', $config->getEmail());
        self::assertSame('secret-key', $config->getApiKey());
        self::assertSame(DealsAndProjectsConfig::DEFAULT_BASE_URL, $config->getBaseUrl());
        self::assertSame(30, $config->getTimeout());
        self::assertSame(10, $config->getConnectTimeout());
        self::assertSame(3, $config->getMaxRetries());
    }

    public function test_authorization_header_is_basic_base64_of_email_and_key(): void
    {
        $config = new DealsAndProjectsConfig('admin@example.com', 'secret-key');

        self::assertSame(
            'Basic ' . base64_encode('admin@example.com:secret-key'),
            $config->getAuthorizationHeader(),
        );
    }

    public function test_base_url_trailing_slash_is_stripped(): void
    {
        $config = new DealsAndProjectsConfig(
            email:   'admin@example.com',
            apiKey:  'k',
            baseUrl: 'https://api.dealsandprojects.com/',
        );

        self::assertSame('https://api.dealsandprojects.com', $config->getBaseUrl());
    }

    public function test_debug_info_masks_the_api_key(): void
    {
        $config = new DealsAndProjectsConfig('admin@example.com', 'super-secret-key');

        $debug = $config->__debugInfo();

        self::assertArrayHasKey('apiKey', $debug);
        self::assertSame('***REDACTED***', $debug['apiKey']);
        self::assertStringNotContainsString('super-secret-key', print_r($debug, true));
    }

    public static function invalidInputsProvider(): array
    {
        return [
            'empty email'        => ['', 'key', 'https://api.dealsandprojects.com', 'email must not be empty'],
            'malformed email'    => ['not-an-email', 'key', 'https://api.dealsandprojects.com', 'email appears malformed'],
            'newline in email'   => ["a@b\nc", 'key', 'https://api.dealsandprojects.com', 'email appears malformed'],
            'empty api key'      => ['a@b.com', '', 'https://api.dealsandprojects.com', 'apiKey must not be empty'],
            'newline in api key' => ['a@b.com', "k\nx", 'https://api.dealsandprojects.com', 'apiKey must not contain line breaks'],
            'non-https base'     => ['a@b.com', 'k', 'http://api.dealsandprojects.com', 'baseUrl must use HTTPS'],
            'empty base url'     => ['a@b.com', 'k', '', 'baseUrl must not be empty'],
        ];
    }

    #[DataProvider('invalidInputsProvider')]
    public function test_it_rejects_invalid_inputs(
        string $email,
        string $apiKey,
        string $baseUrl,
        string $expectedMessageFragment,
    ): void {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/' . preg_quote($expectedMessageFragment, '/') . '/');

        new DealsAndProjectsConfig($email, $apiKey, $baseUrl);
    }

    public function test_it_rejects_non_positive_timeouts(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new DealsAndProjectsConfig('a@b.com', 'k', timeout: 0);
    }

    public function test_it_rejects_negative_max_retries(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new DealsAndProjectsConfig('a@b.com', 'k', maxRetries: -1);
    }

    public function test_from_array_requires_email_and_api_key(): void
    {
        $config = DealsAndProjectsConfig::fromArray([
            'email'   => 'admin@example.com',
            'apiKey'  => 'k',
            'timeout' => 15,
        ]);

        self::assertSame('admin@example.com', $config->getEmail());
        self::assertSame(15, $config->getTimeout());
    }

    public function test_from_array_rejects_missing_keys(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DealsAndProjectsConfig::fromArray(['email' => 'admin@example.com']);
    }

    public function test_from_env_reads_variables(): void
    {
        putenv('DAP_API_EMAIL=env@example.com');
        putenv('DAP_API_KEY=env-key');
        putenv('DAP_API_BASE_URL=https://staging.example.com');

        try {
            $config = DealsAndProjectsConfig::fromEnv();
            self::assertSame('env@example.com', $config->getEmail());
            self::assertSame('env-key', $config->getApiKey());
            self::assertSame('https://staging.example.com', $config->getBaseUrl());
        } finally {
            putenv('DAP_API_EMAIL');
            putenv('DAP_API_KEY');
            putenv('DAP_API_BASE_URL');
        }
    }

    public function test_from_env_throws_when_email_missing(): void
    {
        putenv('DAP_API_EMAIL');
        putenv('DAP_API_KEY=somekey');

        try {
            $this->expectException(InvalidArgumentException::class);
            $this->expectExceptionMessageMatches('/DAP_API_EMAIL/');
            DealsAndProjectsConfig::fromEnv();
        } finally {
            putenv('DAP_API_KEY');
        }
    }
}
