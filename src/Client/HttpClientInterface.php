<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Client;

use miralsoft\dealsandprojects\api\Exception\DealsAndProjectsApiException;

/**
 * Contract for HTTP clients used by resource classes.
 *
 * Decoupling resources from the concrete {@see HttpClient} lets tests inject
 * a stub that returns canned responses without hitting the network.
 */
interface HttpClientInterface
{
    /**
     * Performs a GET request and returns the decoded JSON body.
     *
     * For list endpoints the body is a bare JSON array (numeric keys).
     * For single-resource endpoints the body is a JSON object (string keys).
     * Either way the method returns a PHP array; callers distinguish by shape.
     *
     * @return array<int|string, mixed>
     * @throws DealsAndProjectsApiException
     */
    public function get(string $path): array;

    /**
     * Performs a POST request with a JSON body.
     *
     * POST is never retried automatically — retrying a create call can produce
     * duplicate records if the server did process the first attempt.
     *
     * @param array<string, mixed> $data
     * @return array<int|string, mixed>
     * @throws DealsAndProjectsApiException
     */
    public function post(string $path, array $data = []): array;

    /**
     * Performs a PUT request with a JSON body. Retried on 429 / 5xx.
     *
     * @param array<string, mixed> $data
     * @return array<int|string, mixed>
     * @throws DealsAndProjectsApiException
     */
    public function put(string $path, array $data = []): array;

    /**
     * Performs a multipart/form-data POST — used by the document-upload endpoint.
     *
     * @param array<string, scalar|null> $fields  JSON-metadata form fields.
     * @param string $filePath                    Absolute path to the file to upload.
     * @param string $fileField                   Form field name for the file part.
     * @return array<int|string, mixed>
     * @throws DealsAndProjectsApiException
     */
    public function postMultipart(
        string $path,
        array $fields,
        string $filePath,
        string $fileField = 'file',
    ): array;
}
