<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\DTO;

use miralsoft\dealsandprojects\api\DTO\ContactDTO;
use miralsoft\dealsandprojects\api\DTO\AddressDTO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ContactDTO::class)]
#[CoversClass(AddressDTO::class)]
final class ContactDTOTest extends TestCase
{
    public function test_hydration_matches_the_mixed_endpoint_payload(): void
    {
        $dto = ContactDTO::fromArray([
            'Gender'       => null,
            'Organization' => 'Große Firma',
            'FirstName'    => 'Johannes',
            'LastName'     => 'Geyer',
            'MainCategory' => 'Kunde',
            'Tags'         => ['Golf', 'Hockey'],
            'Address'      => ['City' => 'Lindelburg'],
            'CustomField'  => ['TextFeld' => 'Mit Inhalt'],
            'Communication' => ['PhoneMobile' => '01791141988', 'EMailAddress' => 'test@test.de'],
        ]);

        self::assertSame('Große Firma', $dto->organization);
        self::assertSame(['Golf', 'Hockey'], $dto->tags);
        self::assertInstanceOf(AddressDTO::class, $dto->address);
        self::assertSame('Lindelburg', $dto->address?->city);
        self::assertSame(['TextFeld' => 'Mit Inhalt'], $dto->customField);
        self::assertSame('01791141988', $dto->communication['PhoneMobile']);
    }

    public function test_to_array_round_trips_payload(): void
    {
        $src = [
            'Organization' => 'ACME',
            'Address'      => ['City' => 'Fuerth', 'Street' => 'Nuernberger Strasse 23'],
        ];
        $dto = ContactDTO::fromArray($src);

        $out = $dto->toArray();

        self::assertSame('ACME', $out['Organization']);
        self::assertSame(['Street' => 'Nuernberger Strasse 23', 'City' => 'Fuerth'], $out['Address']);
    }

    public function test_empty_tags_arrays_are_not_materialised(): void
    {
        $dto = ContactDTO::fromArray(['Organization' => 'X', 'Tags' => []]);

        self::assertSame([], $dto->tags);
    }
}
