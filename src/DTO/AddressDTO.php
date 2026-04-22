<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\DTO;

/**
 * Embedded address object used by ContactDTO / ContactPersonDTO and accepted
 * on the Mixed endpoint (/api/mixed).
 *
 * Per https://help.dealsandprojects.com/support/solutions/articles/77000433176
 */
final class AddressDTO extends AbstractDTO
{
    public function __construct(
        public readonly ?string $street         = null,
        public readonly ?string $zipCode        = null,
        public readonly ?string $city           = null,
        public readonly ?string $state          = null,
        public readonly ?string $country        = null,
        public readonly ?string $mailBox        = null,
        public readonly ?string $mailBoxZipCode = null,
        public readonly ?string $addressType    = null,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            street:         self::stringOrNull($data, 'Street'),
            zipCode:        self::stringOrNull($data, 'ZipCode'),
            city:           self::stringOrNull($data, 'City'),
            state:          self::stringOrNull($data, 'State'),
            country:        self::stringOrNull($data, 'Country'),
            mailBox:        self::stringOrNull($data, 'MailBox'),
            mailBoxZipCode: self::stringOrNull($data, 'MailBoxZipCode'),
            addressType:    self::stringOrNull($data, 'AddressType'),
        );
    }

    public function toArray(): array
    {
        return self::filterOutgoing([
            'Street'         => $this->street,
            'ZipCode'        => $this->zipCode,
            'City'           => $this->city,
            'State'          => $this->state,
            'Country'        => $this->country,
            'MailBox'        => $this->mailBox,
            'MailBoxZipCode' => $this->mailBoxZipCode,
            'AddressType'    => $this->addressType,
        ]);
    }
}
