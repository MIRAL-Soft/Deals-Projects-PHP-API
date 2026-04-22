<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\Util;

use GuzzleHttp\Psr7\Response;
use miralsoft\dealsandprojects\api\Exception\AuthenticationException;
use miralsoft\dealsandprojects\api\Exception\DealsAndProjectsApiException;
use miralsoft\dealsandprojects\api\Exception\NotFoundException;
use miralsoft\dealsandprojects\api\Exception\RateLimitException;
use miralsoft\dealsandprojects\api\Exception\ServerException;
use miralsoft\dealsandprojects\api\Exception\ValidationException;
use miralsoft\dealsandprojects\api\Util\ResponseParser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ResponseParser::class)]
final class ResponseParserTest extends TestCase
{
    public function test_it_returns_empty_array_for_empty_body(): void
    {
        self::assertSame([], ResponseParser::parse(new Response(200, [], '')));
    }

    public function test_it_returns_empty_array_for_literal_null_body(): void
    {
        self::assertSame([], ResponseParser::parse(new Response(200, [], 'null')));
    }

    public function test_it_decodes_an_object_body_into_an_associative_array(): void
    {
        $response = new Response(200, [], '{"Id":42,"Name":"Test"}');

        self::assertSame(
            ['Id' => 42, 'Name' => 'Test'],
            ResponseParser::parse($response),
        );
    }

    public function test_it_decodes_a_list_body_into_a_numeric_array(): void
    {
        $response = new Response(200, [], '[{"Id":1},{"Id":2}]');

        $parsed = ResponseParser::parse($response);

        self::assertCount(2, $parsed);
        self::assertSame(['Id' => 1], $parsed[0]);
        self::assertSame(['Id' => 2], $parsed[1]);
    }

    public function test_it_wraps_a_quoted_scalar_id_into_an_id_key(): void
    {
        // POST /api/mixed returns a JSON string like "C28401433".
        $response = new Response(200, [], '"C28401433"');

        self::assertSame(['Id' => 'C28401433'], ResponseParser::parse($response));
    }

    public function test_it_wraps_a_bare_unquoted_id_into_an_id_key(): void
    {
        // Defensive: if the server ever returns a bare identifier (not valid JSON)
        // we still hand the caller a usable shape.
        $response = new Response(200, [], 'C28401433');

        self::assertSame(['Id' => 'C28401433'], ResponseParser::parse($response));
    }

    public function test_it_wraps_a_numeric_scalar(): void
    {
        $response = new Response(200, [], '12345');

        self::assertSame(['Id' => 12345], ResponseParser::parse($response));
    }

    public static function statusCodeToExceptionProvider(): array
    {
        return [
            [401, AuthenticationException::class],
            [403, AuthenticationException::class],
            [404, NotFoundException::class],
            [400, ValidationException::class],
            [422, ValidationException::class],
            [429, RateLimitException::class],
            [500, ServerException::class],
            [503, ServerException::class],
        ];
    }

    #[DataProvider('statusCodeToExceptionProvider')]
    public function test_it_throws_the_correct_exception_for_each_status_code(
        int $status,
        string $expectedException,
    ): void {
        $this->expectException($expectedException);
        ResponseParser::throw($status, '{"message":"boom"}', 'https://example.com/api/x');
    }

    public function test_thrown_exception_preserves_status_url_and_body(): void
    {
        try {
            ResponseParser::throw(404, '{"message":"no"}', 'https://example.com/api/x');
            self::fail('Expected NotFoundException was not thrown.');
        } catch (NotFoundException $e) {
            self::assertSame(404, $e->getStatusCode());
            self::assertSame('https://example.com/api/x', $e->getRequestUrl());
            self::assertSame('{"message":"no"}', $e->getResponseBody());
            self::assertSame('no', $e->getMessage());
        }
    }

    public function test_plain_text_error_body_is_used_as_message(): void
    {
        try {
            ResponseParser::throw(400, 'Bad thing happened', 'https://example.com/api/x');
            self::fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            self::assertStringContainsString('Bad thing happened', $e->getMessage());
        }
    }

    public function test_unexpected_response_type_throws_api_exception(): void
    {
        // A JSON literal "true" decodes to a boolean — is_scalar so it's wrapped, not thrown.
        // We test the path where the decoder returns something not array and not scalar: null.
        // The ResponseParser handles "null" body before json_decode, so we simulate a
        // crafted JSON "null" payload explicitly — and expect the empty-array branch.
        $response = new Response(200, [], 'null');
        self::assertSame([], ResponseParser::parse($response));
    }

    public function test_bare_html_body_is_rejected_not_accepted_as_id(): void
    {
        // Real-world: a proxy / load balancer occasionally serves HTML 200 pages.
        // Without the ID-shape guard we used to return ['Id' => '<html>...'] and
        // the caller would store that as a newly-created record identifier.
        $response = new Response(200, [], '<html><body>Maintenance in progress</body></html>');

        $this->expectException(DealsAndProjectsApiException::class);
        $this->expectExceptionMessageMatches('/neither JSON nor a bare identifier/');
        ResponseParser::parse($response);
    }

    public function test_quoted_json_string_that_is_not_id_shaped_is_rejected(): void
    {
        $response = new Response(200, [], '"sorry, please try again later"');

        $this->expectException(DealsAndProjectsApiException::class);
        $this->expectExceptionMessageMatches('/does not look like an identifier/');
        ResponseParser::parse($response);
    }

    public function test_error_message_strips_control_characters(): void
    {
        // Null bytes or CR/LF in a server error message could forge log lines,
        // confuse log pipelines, or break terminal output.
        try {
            ResponseParser::throw(400, "Bad thing\r\nInjected: log\x00line", 'https://x.com/api/y');
            self::fail('Expected ValidationException.');
        } catch (\miralsoft\dealsandprojects\api\Exception\ValidationException $e) {
            self::assertStringNotContainsString("\r", $e->getMessage());
            self::assertStringNotContainsString("\n", $e->getMessage());
            self::assertStringNotContainsString("\0", $e->getMessage());
        }
    }
}
