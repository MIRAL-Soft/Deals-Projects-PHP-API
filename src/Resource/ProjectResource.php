<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Resource;

use Generator;
use miralsoft\dealsandprojects\api\DTO\ProjectDTO;
use miralsoft\dealsandprojects\api\Query\ProjectQuery;

/**
 * /api/project — project records.
 *
 * Per:
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433180 (list)
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433179 (create)
 *
 * @extends AbstractResource<ProjectDTO>
 */
final class ProjectResource extends AbstractResource
{
    private const string ENDPOINT = '/api/project';

    public function query(): ProjectQuery
    {
        return new ProjectQuery();
    }

    /** @return list<ProjectDTO> */
    public function list(?ProjectQuery $query = null): array
    {
        $qs = ($query ?? new ProjectQuery())->build();
        return $this->fetchList(self::ENDPOINT . $qs, ProjectDTO::class);
    }

    /** @return Generator<int, ProjectDTO, void, void> */
    public function cursor(?ProjectQuery $query = null): Generator
    {
        return $this->paginateAll(self::ENDPOINT, ProjectDTO::class, $query);
    }

    /** @return list<ProjectDTO> */
    public function listAll(?ProjectQuery $query = null): array
    {
        return iterator_to_array($this->cursor($query), preserve_keys: false);
    }

    public function find(int $id): ProjectDTO
    {
        return $this->fetchOne(self::ENDPOINT . '/' . $this->pathSegment($id), ProjectDTO::class);
    }

    /**
     * Creates a new project.
     *
     * Required: `Name` (max 70 chars).
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): ProjectDTO
    {
        return $this->postAndHydrate(self::ENDPOINT, $data, ProjectDTO::class);
    }
}
