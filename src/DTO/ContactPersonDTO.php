<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\DTO;

use DateTimeImmutable;
use miralsoft\dealsandprojects\api\Enum\Gender;

/**
 * Contact person attached to a parent contact.
 *
 * Per https://help.dealsandprojects.com/support/solutions/articles/77000433188
 * and https://help.dealsandprojects.com/support/solutions/articles/77000433190
 */
final class ContactPersonDTO extends AbstractDTO
{
    /**
     * @param list<string>|null     $tags
     * @param array<string, mixed>  $customField
     * @param array<string, string> $communication
     * @param array<string, mixed>  $raw
     */
    public function __construct(
        public readonly int|string|null $id             = null,
        public readonly int|string|null $contactId      = null,
        public readonly ?Gender         $gender         = null,
        public readonly ?string         $firstName      = null,
        public readonly ?string         $lastName       = null,
        public readonly ?string         $title          = null,
        public readonly ?string         $department     = null,
        public readonly ?string         $position       = null,
        public readonly ?DateTimeImmutable $birthday    = null,
        public readonly ?string         $salutation     = null,
        public readonly ?string         $textSalutation = null,
        public readonly ?array          $tags           = null,
        public readonly array           $customField    = [],
        public readonly array           $communication  = [],
        public readonly array           $raw            = [],
    ) {}

    public static function fromArray(array $data): static
    {
        $genderRaw = self::stringOrNull($data, 'Gender');

        return new self(
            id:             self::idOrNull($data, 'Id'),
            contactId:      self::idOrNull($data, 'ContactId'),
            gender:         $genderRaw !== null ? Gender::tryFrom($genderRaw) : null,
            firstName:      self::stringOrNull($data, 'FirstName'),
            lastName:       self::stringOrNull($data, 'LastName'),
            title:          self::stringOrNull($data, 'Title'),
            department:     self::stringOrNull($data, 'Department'),
            position:       self::stringOrNull($data, 'Position'),
            birthday:       self::dateOrNull($data, 'Birthday'),
            salutation:     self::stringOrNull($data, 'Salutation'),
            textSalutation: self::stringOrNull($data, 'TextSalutation'),
            tags:           self::stringListOrNull($data, 'Tags'),
            customField:    self::stringKeyedMap($data, 'CustomField'),
            communication:  self::stringKeyedStringMap($data, 'Communication'),
            raw:            $data,
        );
    }

    public function toArray(): array
    {
        return self::filterOutgoing([
            'Id'             => $this->id,
            'ContactId'      => $this->contactId,
            'Gender'         => $this->gender?->value,
            'FirstName'      => $this->firstName,
            'LastName'       => $this->lastName,
            'Title'          => $this->title,
            'Department'     => $this->department,
            'Position'       => $this->position,
            'Birthday'       => $this->birthday,
            'Salutation'     => $this->salutation,
            'TextSalutation' => $this->textSalutation,
            'Tags'           => $this->tags,
            'CustomField'    => $this->customField   !== [] ? $this->customField   : null,
            'Communication'  => $this->communication !== [] ? $this->communication : null,
        ]);
    }
}
