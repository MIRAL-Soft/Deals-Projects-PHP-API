<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\Util;

use DateTimeImmutable;
use InvalidArgumentException;
use miralsoft\dealsandprojects\api\Util\DateFormatter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DateFormatter::class)]
final class DateFormatterTest extends TestCase
{
    public function test_format_produces_the_deals_and_projects_wire_format(): void
    {
        $dt = new DateTimeImmutable('2026-04-22T10:59:28');

        self::assertSame('2026-04-22T10:59:28', DateFormatter::format($dt));
    }

    public function test_format_passes_null_through(): void
    {
        self::assertNull(DateFormatter::format(null));
    }

    public function test_parse_accepts_the_canonical_format(): void
    {
        $parsed = DateFormatter::parse('2026-04-22T10:59:28');

        self::assertInstanceOf(DateTimeImmutable::class, $parsed);
        self::assertSame('2026-04-22T10:59:28', $parsed->format('Y-m-d\TH:i:s'));
    }

    public function test_parse_is_lenient_with_variants(): void
    {
        // Date-only fallback.
        self::assertSame(
            '2026-04-22',
            DateFormatter::parse('2026-04-22')?->format('Y-m-d'),
        );

        // ISO-8601 with offset.
        self::assertSame(
            '2026-04-22T10:59:28+02:00',
            DateFormatter::parse('2026-04-22T10:59:28+02:00')?->format('c'),
        );
    }

    public function test_parse_returns_null_for_null_and_empty(): void
    {
        self::assertNull(DateFormatter::parse(null));
        self::assertNull(DateFormatter::parse(''));
    }

    public function test_parse_throws_on_garbage_input(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DateFormatter::parse('not-a-date');
    }
}
