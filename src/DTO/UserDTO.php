<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\DTO;

use miralsoft\dealsandprojects\api\Enum\Gender;

/**
 * A Deals & Projects user, as returned by GET /api/user.
 *
 * Per https://help.dealsandprojects.com/support/solutions/articles/77000433193
 */
final class UserDTO extends AbstractDTO
{
    public function __construct(
        public readonly ?int    $id              = null,
        public readonly ?string $firstName       = null,
        public readonly ?string $lastName        = null,
        public readonly ?string $emailAddress    = null,
        public readonly ?Gender $gender          = null,
        public readonly ?bool   $isAdministrator = null,
        public readonly ?bool   $isActive        = null,
    ) {}

    public static function fromArray(array $data): static
    {
        $genderRaw = self::stringOrNull($data, 'Gender');

        return new self(
            id:              self::intOrNull($data, 'Id'),
            firstName:       self::stringOrNull($data, 'FirstName'),
            lastName:        self::stringOrNull($data, 'LastName'),
            emailAddress:    self::stringOrNull($data, 'EmailAddress'),
            gender:          $genderRaw !== null ? Gender::tryFrom($genderRaw) : null,
            isAdministrator: self::boolOrNull($data, 'IsAdministrator'),
            isActive:        self::boolOrNull($data, 'IsActive'),
        );
    }

    public function toArray(): array
    {
        return self::filterOutgoing([
            'Id'              => $this->id,
            'FirstName'       => $this->firstName,
            'LastName'        => $this->lastName,
            'EmailAddress'    => $this->emailAddress,
            'Gender'          => $this->gender?->value,
            'IsAdministrator' => $this->isAdministrator,
            'IsActive'        => $this->isActive,
        ]);
    }
}
