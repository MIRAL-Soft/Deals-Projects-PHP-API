<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\Util;

use miralsoft\dealsandprojects\api\Util\IdNormalizer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(IdNormalizer::class)]
final class IdNormalizerTest extends TestCase
{
    public function test_to_string_preserves_letter_prefixed_ids(): void
    {
        self::assertSame('C28401433', IdNormalizer::toString('C28401433'));
        self::assertSame('P28401434', IdNormalizer::toString('P28401434'));
        self::assertSame('Document_33770', IdNormalizer::toString('Document_33770'));
    }

    public function test_to_string_casts_integers(): void
    {
        self::assertSame('42', IdNormalizer::toString(42));
    }

    public function test_to_int_unwraps_letter_prefix(): void
    {
        self::assertSame(28401433, IdNormalizer::toInt('C28401433'));
        self::assertSame(33770, IdNormalizer::toInt('Document_33770'));
    }

    public function test_to_int_handles_plain_numeric_strings(): void
    {
        self::assertSame(3916009, IdNormalizer::toInt('3916009'));
    }

    public function test_to_int_returns_null_for_empty_or_non_digit_input(): void
    {
        self::assertNull(IdNormalizer::toInt(null));
        self::assertNull(IdNormalizer::toInt(''));
        self::assertNull(IdNormalizer::toInt('abc'));
    }

    public function test_is_valid_accepts_the_common_id_shapes(): void
    {
        self::assertTrue(IdNormalizer::isValid(42));
        self::assertTrue(IdNormalizer::isValid('42'));
        self::assertTrue(IdNormalizer::isValid('C28401433'));
        self::assertTrue(IdNormalizer::isValid('Document_33770'));

        self::assertFalse(IdNormalizer::isValid(null));
        self::assertFalse(IdNormalizer::isValid(''));
        self::assertFalse(IdNormalizer::isValid(0));
        self::assertFalse(IdNormalizer::isValid('no-digits-here'));
    }

    public function test_is_valid_rejects_injected_garbage_that_contains_digits(): void
    {
        // The previous, unanchored regex accepted any string containing a digit.
        // An anchored pattern rejects these outright.
        self::assertFalse(IdNormalizer::isValid("'; DROP TABLE users; --1"));
        self::assertFalse(IdNormalizer::isValid('123 OR 1=1'));
        self::assertFalse(IdNormalizer::isValid('abc 42 def'));
        self::assertFalse(IdNormalizer::isValid('42/escape'));
    }
}
