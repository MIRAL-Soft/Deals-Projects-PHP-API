<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\DTO;

use miralsoft\dealsandprojects\api\DTO\UserDTO;
use miralsoft\dealsandprojects\api\Enum\Gender;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(UserDTO::class)]
final class UserDTOTest extends TestCase
{
    public function test_full_response_is_hydrated(): void
    {
        $dto = UserDTO::fromArray([
            'Id'              => 7874,
            'FirstName'       => 'Hans',
            'LastName'        => 'Gast',
            'EmailAddress'    => 'test@test.de',
            'Gender'          => 'Male',
            'IsAdministrator' => false,
            'IsActive'        => true,
        ]);

        self::assertSame(7874, $dto->id);
        self::assertSame(Gender::Male, $dto->gender);
        self::assertFalse($dto->isAdministrator);
        self::assertTrue($dto->isActive);
    }

    public function test_administrator_with_empty_first_name(): void
    {
        // Real D&P payload seen in the docs — administrator with empty FirstName.
        $dto = UserDTO::fromArray([
            'Id'              => 2,
            'FirstName'       => '',
            'LastName'        => 'Administrator',
            'EmailAddress'    => 'geyer@meier.de',
            'Gender'          => 'Male',
            'IsAdministrator' => true,
            'IsActive'        => true,
        ]);

        self::assertNull($dto->firstName);
        self::assertTrue($dto->isAdministrator);
    }
}
