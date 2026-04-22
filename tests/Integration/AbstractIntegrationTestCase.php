<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Integration;

use miralsoft\dealsandprojects\api\Client\HttpClient;
use miralsoft\dealsandprojects\api\Config\DealsAndProjectsConfig;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../TestConfig.php';

/**
 * Base class for read-only integration tests against the live Deals & Projects API.
 *
 * These tests are NEVER run in the default unit-test suite. They require a
 * populated `tests/.env.test` file; when any required credential is missing,
 * every test in the suite marks itself skipped (the build never fails because
 * of absent credentials).
 *
 * Integration tests must be strictly read-only — POST / PUT / DELETE against
 * the live API are forbidden by convention and by code review. Anything that
 * would mutate server state belongs in a unit test with a mocked HttpClient.
 */
#[Group('integration')]
abstract class AbstractIntegrationTestCase extends TestCase
{
    protected HttpClient $http;

    protected function setUp(): void
    {
        parent::setUp();

        if (!defined('DAP_TEST_EMAIL') || DAP_TEST_EMAIL === '' || DAP_TEST_API_KEY === '') {
            $this->markTestSkipped(
                'Integration tests skipped: credentials missing. '
                . 'Copy tests/.env.test.example to tests/.env.test and fill in DAP_API_EMAIL + DAP_API_KEY to enable.',
            );
        }

        $this->http = new HttpClient(new DealsAndProjectsConfig(
            email:   DAP_TEST_EMAIL,
            apiKey:  DAP_TEST_API_KEY,
            baseUrl: DAP_TEST_BASE_URL,
        ));
    }
}
