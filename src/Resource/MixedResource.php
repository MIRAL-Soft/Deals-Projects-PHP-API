<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Resource;

/**
 * /api/mixed — write-only endpoint for atomically creating a contact and
 * (optionally) its first contact person in a single request.
 *
 * The server returns the new record's ID as a bare JSON string with a letter
 * prefix: `C12345` for a contact, `P12345` for a contact person. When the
 * payload contains both organisation / company and person fields, both are
 * created atomically and two IDs are returned.
 *
 * Per https://help.dealsandprojects.com/support/solutions/articles/77000433176
 *
 * This resource does not materialise a DTO (the response is a bare identifier),
 * so the TDto generic is declared with the abstract base to satisfy PHPStan
 * without committing to a specific concrete DTO.
 *
 * @extends AbstractResource<\miralsoft\dealsandprojects\api\DTO\AbstractDTO>
 */
final class MixedResource extends AbstractResource
{
    private const string ENDPOINT = '/api/mixed';

    /**
     * Creates a contact (and optionally a contact person) atomically.
     *
     * @param array<string, mixed> $data  Fields documented under the /api/mixed endpoint.
     * @return string  The returned identifier(s), verbatim. A single ID is
     *                 returned as-is (e.g. "C28401433"); when both contact and
     *                 person are created the server returns the combined
     *                 identifier, which the caller can split on non-letter
     *                 boundaries if needed.
     * @throws \miralsoft\dealsandprojects\api\Exception\DealsAndProjectsApiException
     *         when the server returns a 2xx without a recognisable identifier —
     *         an empty string would otherwise become part of a downstream URL
     *         (e.g. `/api/contact/`) and trigger the list endpoint instead.
     */
    public function create(array $data): string
    {
        $response = $this->http->post(self::ENDPOINT, $data);
        $id       = isset($response['Id']) ? (string) $response['Id'] : '';
        if ($id === '') {
            throw new \miralsoft\dealsandprojects\api\Exception\DealsAndProjectsApiException(
                message:      'Deals & Projects /api/mixed returned a 2xx without an identifier.',
                requestUrl:   self::ENDPOINT,
            );
        }
        return $id;
    }
}
