<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\DTO;

use DateTimeImmutable;

/**
 * A task record.
 *
 * Per:
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433187 (create)
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433194 (list)
 */
final class TaskDTO extends AbstractDTO
{
    /**
     * @param array<string, mixed> $customField
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly ?int            $id              = null,
        public readonly ?string         $subject         = null,
        public readonly ?string         $description     = null,
        public readonly ?string         $state           = null,
        public readonly ?string         $user            = null,
        public readonly int|string|null $userId          = null,
        public readonly int|string|null $contactId       = null,
        public readonly ?int            $projectId       = null,
        public readonly ?DateTimeImmutable $startDate    = null,
        public readonly ?DateTimeImmutable $endDate      = null,
        public readonly ?DateTimeImmutable $deadline     = null,
        public readonly ?bool           $isBillable      = null,
        public readonly array           $customField     = [],
        public readonly array           $raw             = [],
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            id:          self::intOrNull($data, 'Id'),
            subject:     self::stringOrNull($data, 'Subject'),
            description: self::stringOrNull($data, 'Description'),
            state:       self::stringOrNull($data, 'State'),
            user:        self::stringOrNull($data, 'User'),
            userId:      self::idOrNull($data, 'UserId'),
            contactId:   self::idOrNull($data, 'ContactId'),
            projectId:   self::intOrNull($data, 'ProjectId'),
            startDate:   self::dateOrNull($data, 'StartDate'),
            endDate:     self::dateOrNull($data, 'EndDate'),
            deadline:    self::dateOrNull($data, 'Deadline'),
            isBillable:  self::boolOrNull($data, 'IsBillable'),
            customField: self::stringKeyedMap($data, 'CustomField'),
            raw:         $data,
        );
    }

    public function toArray(): array
    {
        return self::filterOutgoing([
            'Id'          => $this->id,
            'Subject'     => $this->subject,
            'Description' => $this->description,
            'State'       => $this->state,
            'User'        => $this->user,
            'UserId'      => $this->userId,
            'ContactId'   => $this->contactId,
            'ProjectId'   => $this->projectId,
            'StartDate'   => $this->startDate,
            'EndDate'     => $this->endDate,
            'Deadline'    => $this->deadline,
            'IsBillable'  => $this->isBillable,
            'CustomField' => $this->customField !== [] ? $this->customField : null,
        ]);
    }
}
