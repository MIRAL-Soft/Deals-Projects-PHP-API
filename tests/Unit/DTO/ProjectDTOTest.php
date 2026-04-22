<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\DTO;

use DateTimeImmutable;
use miralsoft\dealsandprojects\api\DTO\ProjectDTO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProjectDTO::class)]
final class ProjectDTOTest extends TestCase
{
    public function test_from_array_hydrates_every_documented_field(): void
    {
        $dto = ProjectDTO::fromArray([
            'Id'                 => 42,
            'CreatedByUserId'    => 2,
            'Name'               => 'Site redesign',
            'LongDescription'    => 'Marketing refresh',
            'Category'           => 'Consulting',
            'State'              => 'Setup',
            'CustomerName'       => 'ACME Corp',
            'CustomerId'         => '3916009',
            'ProjectManagerName' => 'a@b.com',
            'ProjectManagerId'   => 27625779,
            'StartDate'          => '2026-05-01T00:00:00',
            'EndDate'            => '2026-09-30T00:00:00',
            'CustomField'        => ['Bereiche' => 'Marketing'],
            'Users'              => [['Id' => 1], ['Id' => 2]],
        ]);

        self::assertSame(42, $dto->id);
        self::assertSame('Site redesign', $dto->name);
        self::assertSame('Setup', $dto->state);
        self::assertSame('3916009', $dto->customerId);
        self::assertSame(27625779, $dto->projectManagerId);
        self::assertInstanceOf(DateTimeImmutable::class, $dto->startDate);
        self::assertSame('2026-05-01', $dto->startDate->format('Y-m-d'));
        self::assertSame(['Bereiche' => 'Marketing'], $dto->customField);
        self::assertCount(2, $dto->users);
    }

    public function test_from_array_tolerates_missing_fields(): void
    {
        $dto = ProjectDTO::fromArray(['Name' => 'X']);

        self::assertSame('X', $dto->name);
        self::assertNull($dto->state);
        self::assertSame([], $dto->customField);
    }

    public function test_localized_state_is_preserved_verbatim(): void
    {
        // Real-world: a German-language D&P installation returns "Umsetzung" here.
        $dto = ProjectDTO::fromArray(['State' => 'Umsetzung']);

        self::assertSame('Umsetzung', $dto->state);
    }

    public function test_to_array_emits_wire_format_and_skips_null_fields(): void
    {
        $dto = new ProjectDTO(
            name:      'Minimal',
            state:     'Implementation',
            startDate: new DateTimeImmutable('2026-05-01T00:00:00'),
        );

        $out = $dto->toArray();

        self::assertSame('Minimal',    $out['Name']);
        self::assertSame('Implementation', $out['State']);
        self::assertSame('2026-05-01T00:00:00', $out['StartDate']);
        self::assertArrayNotHasKey('Id', $out);
        self::assertArrayNotHasKey('CustomField', $out);
    }

    public function test_raw_field_preserves_unknown_fields(): void
    {
        $dto = ProjectDTO::fromArray([
            'Name'        => 'X',
            'UndocumentedFutureField' => ['x' => 1],
        ]);

        self::assertArrayHasKey('UndocumentedFutureField', $dto->raw);
    }
}
