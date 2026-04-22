<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\DTO;

/**
 * A row of a user-defined custom table.
 *
 * Per:
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433189 (list)
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433195 (create)
 */
final class CustomTableEntryDTO extends AbstractDTO
{
    /**
     * @param array<string, mixed> $customField
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly ?int            $id              = null,
        public readonly ?int            $createdByUserId = null,
        public readonly ?string         $tableName       = null,
        public readonly ?string         $ownerName       = null,
        public readonly int|string|null $ownerId         = null,
        public readonly ?string         $subject         = null,
        public readonly array           $customField     = [],
        public readonly array           $raw             = [],
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            id:              self::intOrNull($data, 'Id'),
            createdByUserId: self::intOrNull($data, 'CreatedByUserId'),
            tableName:       self::stringOrNull($data, 'TableName'),
            ownerName:       self::stringOrNull($data, 'OwnerName'),
            ownerId:         self::idOrNull($data, 'OwnerId'),
            subject:         self::stringOrNull($data, 'Subject'),
            customField:     self::stringKeyedMap($data, 'CustomField'),
            raw:             $data,
        );
    }

    public function toArray(): array
    {
        return self::filterOutgoing([
            'Id'              => $this->id,
            'CreatedByUserId' => $this->createdByUserId,
            'TableName'       => $this->tableName,
            'OwnerName'       => $this->ownerName,
            'OwnerId'         => $this->ownerId,
            'Subject'         => $this->subject,
            'CustomField'     => $this->customField !== [] ? $this->customField : null,
        ]);
    }
}
