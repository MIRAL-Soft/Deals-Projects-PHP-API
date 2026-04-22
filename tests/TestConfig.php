<?php

declare(strict_types=1);

/**
 * Test configuration for Deals & Projects API integration tests.
 *
 * Credentials are read from tests/.env.test (see .env.test.example).
 * When the file is missing or the variables are empty, integration
 * tests must call markTestSkipped() — they must never fail the build
 * just because credentials are absent.
 *
 * Required variables (see tests/.env.test.example):
 *   DAP_API_EMAIL     — email address of an administrator user
 *   DAP_API_KEY       — API key obtained from /Login/GetApiKey
 *   DAP_API_BASE_URL  — defaults to https://api.dealsandprojects.com
 *
 * NEVER commit a real API key here.
 */

define('DAP_TEST_EMAIL',    getenv('DAP_API_EMAIL')    ?: '');
define('DAP_TEST_API_KEY',  getenv('DAP_API_KEY')      ?: '');
define('DAP_TEST_BASE_URL', getenv('DAP_API_BASE_URL') ?: 'https://api.dealsandprojects.com');
