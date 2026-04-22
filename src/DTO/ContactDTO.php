<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\DTO;

use DateTimeImmutable;
use miralsoft\dealsandprojects\api\Enum\Gender;

/**
 * A Deals & Projects contact (company or private person).
 *
 * Fields are a union of what the Mixed-create endpoint (/api/mixed) accepts
 * and what the contact list endpoint (/api/contact) returns. Because the
 * underlying docs only specify the write-side field list exhaustively and
 * leave the read-side response open-ended, unknown fields are preserved on
 * the {@see $raw} property so callers can access them without a library update.
 *
 * Per https://help.dealsandprojects.com/support/solutions/articles/77000433176
 * and https://help.dealsandprojects.com/support/solutions/articles/77000433185
 */
final class ContactDTO extends AbstractDTO
{
    /**
     * @param list<string>|null     $tags          Free-text tag / "Merkmal" labels.
     * @param array<string, mixed>  $customField   Opaque key/value map.
     * @param array<string, string> $communication Channel→value map keyed by {@see \miralsoft\dealsandprojects\api\Enum\CommunicationType}.
     * @param array<string, mixed>  $raw           Full wire payload, for fields that are not in the documented field list.
     */
    public function __construct(
        public readonly int|string|null $id                    = null,
        public readonly ?Gender         $gender                = null,
        public readonly ?string         $title                 = null,
        public readonly ?string         $firstName             = null,
        public readonly ?string         $lastName              = null,
        public readonly ?string         $organization          = null,
        public readonly ?string         $organization2         = null,
        public readonly ?string         $organization3         = null,
        public readonly ?string         $department            = null,
        public readonly ?string         $position              = null,
        public readonly ?string         $salutation            = null,
        public readonly ?string         $textSalutation        = null,
        public readonly ?DateTimeImmutable $birthday           = null,
        public readonly ?string         $accountManager        = null,
        public readonly ?int            $accountManagerId      = null,
        public readonly ?string         $customerNo            = null,
        public readonly ?string         $vatIdNumber           = null,
        public readonly ?string         $mainCategory          = null,
        public readonly ?array          $tags                  = null,
        public readonly ?bool           $blockedForMailingList = null,
        public readonly ?AddressDTO     $address               = null,
        public readonly array           $customField           = [],
        public readonly array           $communication         = [],
        public readonly array           $raw                   = [],
    ) {}

    public static function fromArray(array $data): static
    {
        $genderRaw = self::stringOrNull($data, 'Gender');
        $addressWire = self::arrayOrNull($data, 'Address');
        /** @var array<string, mixed>|null $address  Narrow: Address is always an object on the wire. */
        $address = $addressWire === null ? null : self::stringKeyedMap($data, 'Address');

        return new self(
            id:                    self::idOrNull($data, 'Id'),
            gender:                $genderRaw !== null ? Gender::tryFrom($genderRaw) : null,
            title:                 self::stringOrNull($data, 'Title'),
            firstName:             self::stringOrNull($data, 'FirstName'),
            lastName:              self::stringOrNull($data, 'LastName'),
            organization:          self::stringOrNull($data, 'Organization'),
            organization2:         self::stringOrNull($data, 'Organization2'),
            organization3:         self::stringOrNull($data, 'Organization3'),
            department:            self::stringOrNull($data, 'Department'),
            position:              self::stringOrNull($data, 'Position'),
            salutation:            self::stringOrNull($data, 'Salutation'),
            textSalutation:        self::stringOrNull($data, 'TextSalutation'),
            birthday:              self::dateOrNull($data, 'Birthday'),
            accountManager:        self::stringOrNull($data, 'AccountManager'),
            accountManagerId:      self::intOrNull($data, 'AccountManagerId'),
            customerNo:            self::stringOrNull($data, 'CustomerNo'),
            vatIdNumber:           self::stringOrNull($data, 'VATIDNumber'),
            mainCategory:          self::stringOrNull($data, 'MainCategory'),
            tags:                  self::stringListOrNull($data, 'Tags'),
            blockedForMailingList: self::boolOrNull($data, 'BlockedForMailingList'),
            address:               $address !== null ? AddressDTO::fromArray($address) : null,
            customField:           self::stringKeyedMap($data, 'CustomField'),
            communication:         self::stringKeyedStringMap($data, 'Communication'),
            raw:                   $data,
        );
    }

    public function toArray(): array
    {
        return self::filterOutgoing([
            'Id'                    => $this->id,
            'Gender'                => $this->gender?->value,
            'Title'                 => $this->title,
            'FirstName'             => $this->firstName,
            'LastName'              => $this->lastName,
            'Organization'          => $this->organization,
            'Organization2'         => $this->organization2,
            'Organization3'         => $this->organization3,
            'Department'            => $this->department,
            'Position'              => $this->position,
            'Salutation'            => $this->salutation,
            'TextSalutation'        => $this->textSalutation,
            'Birthday'              => $this->birthday,
            'AccountManager'        => $this->accountManager,
            'AccountManagerId'      => $this->accountManagerId,
            'CustomerNo'            => $this->customerNo,
            'VATIDNumber'           => $this->vatIdNumber,
            'MainCategory'          => $this->mainCategory,
            'Tags'                  => $this->tags,
            'BlockedForMailingList' => $this->blockedForMailingList,
            'Address'               => $this->address,
            'CustomField'           => $this->customField !== [] ? $this->customField : null,
            'Communication'         => $this->communication !== [] ? $this->communication : null,
        ]);
    }
}
