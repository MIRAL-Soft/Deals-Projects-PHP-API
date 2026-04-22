<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Resource;

use Generator;
use miralsoft\dealsandprojects\api\DTO\TaskDTO;
use miralsoft\dealsandprojects\api\Query\TaskQuery;

/**
 * /api/task — task records.
 *
 * Per:
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433194 (list)
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433187 (create)
 *
 * @extends AbstractResource<TaskDTO>
 */
final class TaskResource extends AbstractResource
{
    private const string ENDPOINT = '/api/task';

    public function query(): TaskQuery
    {
        return new TaskQuery();
    }

    /** @return list<TaskDTO> */
    public function list(?TaskQuery $query = null): array
    {
        $qs = ($query ?? new TaskQuery())->build();
        return $this->fetchList(self::ENDPOINT . $qs, TaskDTO::class);
    }

    /** @return Generator<int, TaskDTO, void, void> */
    public function cursor(?TaskQuery $query = null): Generator
    {
        return $this->paginateAll(self::ENDPOINT, TaskDTO::class, $query);
    }

    /** @return list<TaskDTO> */
    public function listAll(?TaskQuery $query = null): array
    {
        return iterator_to_array($this->cursor($query), preserve_keys: false);
    }

    /**
     * Creates a new task.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): TaskDTO
    {
        return $this->postAndHydrate(self::ENDPOINT, $data, TaskDTO::class);
    }
}
