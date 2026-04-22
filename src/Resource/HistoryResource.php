<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Resource;

use miralsoft\dealsandprojects\api\DTO\HistoryEntryDTO;

/**
 * /api/history — write-only endpoint for appending a history entry to a
 * contact, person and/or project.
 *
 * Per https://help.dealsandprojects.com/support/solutions/articles/77000433191
 *
 * @extends AbstractResource<\miralsoft\dealsandprojects\api\DTO\AbstractDTO>
 */
final class HistoryResource extends AbstractResource
{
    private const string ENDPOINT = '/api/history';

    /**
     * Creates a history entry.
     *
     * Required: `Content` (must be HTML).
     * When attaching documents via `DocumentIds`, `IsHTML` must be set to true.
     *
     * @param array<string, mixed> $data
     * @return string The newly created history-entry ID, as returned by the server.
     * @throws \miralsoft\dealsandprojects\api\Exception\DealsAndProjectsApiException
     *         when the server returns a 2xx without a recognisable identifier.
     */
    public function create(array $data): string
    {
        $response = $this->http->post(self::ENDPOINT, $data);
        $id       = isset($response['Id']) ? (string) $response['Id'] : '';
        if ($id === '') {
            throw new \miralsoft\dealsandprojects\api\Exception\DealsAndProjectsApiException(
                message:    'Deals & Projects /api/history returned a 2xx without an identifier.',
                requestUrl: self::ENDPOINT,
            );
        }
        return $id;
    }

    /**
     * Convenience wrapper: accepts a DTO and returns the created ID.
     */
    public function createFromDto(HistoryEntryDTO $entry): string
    {
        return $this->create($entry->toArray());
    }
}
