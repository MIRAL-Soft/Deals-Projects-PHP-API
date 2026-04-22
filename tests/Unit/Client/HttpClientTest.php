<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\Client;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use miralsoft\dealsandprojects\api\Client\HttpClient;
use miralsoft\dealsandprojects\api\Config\DealsAndProjectsConfig;
use miralsoft\dealsandprojects\api\Exception\AuthenticationException;
use miralsoft\dealsandprojects\api\Exception\DealsAndProjectsApiException;
use miralsoft\dealsandprojects\api\Exception\NotFoundException;
use miralsoft\dealsandprojects\api\Exception\ValidationException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HttpClient::class)]
final class HttpClientTest extends TestCase
{
    /** @var Request[] */
    private array $capturedRequests = [];

    private function makeClient(array $queuedResponses): HttpClient
    {
        $this->capturedRequests = [];

        $mock  = new MockHandler($queuedResponses);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($this->capturedRequests));

        $guzzle = new GuzzleClient(['handler' => $stack]);
        $config = new DealsAndProjectsConfig(
            email:  'admin@example.com',
            apiKey: 'secret',
        );

        return new HttpClient($config, $guzzle);
    }

    public function test_get_injects_basic_auth_and_expected_headers(): void
    {
        $client = $this->makeClient([
            new Response(200, [], '{"Id":1}'),
        ]);

        $client->get('/api/project/1');

        $request = $this->capturedRequests[0]['request'];
        self::assertSame('GET', $request->getMethod());
        self::assertStringEndsWith('/api/project/1', (string) $request->getUri());
        self::assertSame(
            'Basic ' . base64_encode('admin@example.com:secret'),
            $request->getHeaderLine('Authorization'),
        );
        self::assertSame('application/json', $request->getHeaderLine('Accept'));
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertStringStartsWith('miralsoft-dealsandprojects-php/', $request->getHeaderLine('User-Agent'));
    }

    public function test_post_sends_json_body(): void
    {
        $client = $this->makeClient([
            new Response(200, [], '"C28401433"'),
        ]);

        $result = $client->post('/api/mixed', ['Organization' => 'Acme']);

        self::assertSame(['Id' => 'C28401433'], $result);

        $request = $this->capturedRequests[0]['request'];
        self::assertSame('POST', $request->getMethod());
        self::assertSame('{"Organization":"Acme"}', (string) $request->getBody());
    }

    public function test_put_sends_json_body(): void
    {
        $client = $this->makeClient([
            new Response(200, [], '{}'),
        ]);

        $client->put('/api/contact/1', ['CustomerNo' => '25']);

        $request = $this->capturedRequests[0]['request'];
        self::assertSame('PUT', $request->getMethod());
        self::assertSame('{"CustomerNo":"25"}', (string) $request->getBody());
    }

    public function test_http_404_raises_not_found(): void
    {
        $client = $this->makeClient([new Response(404, [], '{"message":"missing"}')]);

        $this->expectException(NotFoundException::class);
        $client->get('/api/project/999');
    }

    public function test_http_401_raises_authentication(): void
    {
        $client = $this->makeClient([new Response(401)]);

        $this->expectException(AuthenticationException::class);
        $client->get('/api/contact');
    }

    public function test_http_422_raises_validation(): void
    {
        $client = $this->makeClient([new Response(422, [], '{"message":"bad"}')]);

        $this->expectException(ValidationException::class);
        $client->post('/api/project', []);
    }

    public function test_list_response_is_returned_as_numeric_array(): void
    {
        $client = $this->makeClient([
            new Response(200, [], '[{"Id":1},{"Id":2},{"Id":3}]'),
        ]);

        $result = $client->get('/api/contact');

        self::assertCount(3, $result);
        self::assertSame(['Id' => 1], $result[0]);
        self::assertSame(['Id' => 3], $result[2]);
    }

    public function test_post_does_not_retry_on_5xx(): void
    {
        // Two 500s queued; if POST retried we'd consume both, fail on the empty queue later,
        // and never throw ServerException on the first attempt. We assert the first attempt
        // fails immediately by checking only one request was made.
        $client = $this->makeClient([
            new Response(500),
            new Response(500),
        ]);

        try {
            $client->post('/api/mixed', ['Organization' => 'x']);
            self::fail('Expected an exception for the 500 response.');
        } catch (DealsAndProjectsApiException) {
            // Only one request should have been sent — POST must not retry.
            self::assertCount(1, $this->capturedRequests);
        }
    }
}
