<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\DTO;

use DateTimeImmutable;

/**
 * A Deals & Projects project.
 *
 * Per:
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433179 (create)
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433180 (list)
 *
 * Note: {@see $state} is typed as string rather than as the
 * {@see \miralsoft\dealsandprojects\api\Enum\ProjectState} enum. The documentation lists English
 * values (Setup, Implementation, …) but in practice the server returns them localised to the
 * installation's language on GET (e.g. "Umsetzung" on a German install). Typing the field as an
 * enum would silently drop valid values; callers that want to compare against the canonical
 * English values should pipe `$dto->state` through `ProjectState::tryFrom(...)` themselves.
 */
final class ProjectDTO extends AbstractDTO
{
    /**
     * @param array<string, mixed> $customField
     * @param list<mixed>          $users
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly ?int               $id                 = null,
        public readonly ?int               $createdByUserId    = null,
        public readonly ?string            $name               = null,
        public readonly ?string            $longDescription    = null,
        public readonly ?string            $category           = null,
        public readonly ?string            $state              = null,
        public readonly ?string            $customerName       = null,
        public readonly int|string|null    $customerId         = null,
        public readonly ?string            $projectManagerName = null,
        public readonly int|string|null    $projectManagerId   = null,
        public readonly ?DateTimeImmutable $startDate          = null,
        public readonly ?DateTimeImmutable $endDate            = null,
        public readonly array              $users              = [],
        public readonly array              $customField        = [],
        public readonly array              $raw                = [],
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            id:                 self::intOrNull($data, 'Id'),
            createdByUserId:    self::intOrNull($data, 'CreatedByUserId'),
            name:               self::stringOrNull($data, 'Name'),
            longDescription:    self::stringOrNull($data, 'LongDescription'),
            category:           self::stringOrNull($data, 'Category'),
            state:              self::stringOrNull($data, 'State'),
            customerName:       self::stringOrNull($data, 'CustomerName'),
            customerId:         self::idOrNull($data, 'CustomerId'),
            projectManagerName: self::stringOrNull($data, 'ProjectManagerName'),
            projectManagerId:   self::idOrNull($data, 'ProjectManagerId'),
            startDate:          self::dateOrNull($data, 'StartDate'),
            endDate:            self::dateOrNull($data, 'EndDate'),
            users:              self::listOrEmpty($data, 'Users'),
            customField:        self::stringKeyedMap($data, 'CustomField'),
            raw:                $data,
        );
    }

    public function toArray(): array
    {
        return self::filterOutgoing([
            'Id'                 => $this->id,
            'CreatedByUserId'    => $this->createdByUserId,
            'Name'               => $this->name,
            'LongDescription'    => $this->longDescription,
            'Category'           => $this->category,
            'State'              => $this->state,
            'CustomerName'       => $this->customerName,
            'CustomerId'         => $this->customerId,
            'ProjectManagerName' => $this->projectManagerName,
            'ProjectManagerId'   => $this->projectManagerId,
            'StartDate'          => $this->startDate,
            'EndDate'            => $this->endDate,
            'Users'              => $this->users       !== [] ? $this->users       : null,
            'CustomField'        => $this->customField !== [] ? $this->customField : null,
        ]);
    }
}
