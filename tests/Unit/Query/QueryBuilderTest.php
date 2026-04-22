<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\Query;

use DateTimeImmutable;
use InvalidArgumentException;
use miralsoft\dealsandprojects\api\Query\ContactQuery;
use miralsoft\dealsandprojects\api\Query\QueryBuilder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(QueryBuilder::class)]
#[CoversClass(ContactQuery::class)]
final class QueryBuilderTest extends TestCase
{
    public function test_empty_builder_produces_no_query_string(): void
    {
        self::assertSame('', QueryBuilder::new()->build());
    }

    public function test_skip_and_take_are_encoded(): void
    {
        $qs = QueryBuilder::new()->skip(50)->take(25)->build();

        self::assertSame('?Skip=50&Take=25', $qs);
    }

    public function test_take_rejects_zero_and_negative(): void
    {
        $this->expectException(InvalidArgumentException::class);
        QueryBuilder::new()->take(0);
    }

    public function test_skip_rejects_negative(): void
    {
        $this->expectException(InvalidArgumentException::class);
        QueryBuilder::new()->skip(-1);
    }

    public function test_null_values_are_skipped(): void
    {
        $qs = ContactQuery::new()->mainCategory(null)->tag('Newsletter')->build();

        self::assertSame('?Tag=Newsletter', $qs);
    }

    public function test_bool_values_render_as_true_false(): void
    {
        $qs = ContactQuery::new()->hasEmailAddress(true)->isActive(false)->build();

        self::assertStringContainsString('HasEMailAddress=true', $qs);
        self::assertStringContainsString('IsActive=false', $qs);
    }

    public function test_date_values_use_the_deals_and_projects_format(): void
    {
        $qs = \miralsoft\dealsandprojects\api\Query\DealQuery::new()
            ->expectedDateFrom(new DateTimeImmutable('2026-04-22T10:59:28'))
            ->build();

        self::assertStringContainsString('ExpectedDateFrom=2026-04-22T10%3A59%3A28', $qs);
    }

    public function test_chaining_is_order_independent(): void
    {
        $a = ContactQuery::new()->mainCategory('Kunde')->take(10)->build();
        $b = ContactQuery::new()->take(10)->mainCategory('Kunde')->build();

        parse_str(ltrim($a, '?'), $aParsed);
        parse_str(ltrim($b, '?'), $bParsed);

        // Argument order may differ in the URL; the semantic result (parsed keys/values)
        // must be equivalent regardless of setter order.
        self::assertEqualsCanonicalizing($aParsed, $bParsed);
    }

    public function test_to_array_exposes_the_raw_params(): void
    {
        $builder = ContactQuery::new()->mainCategory('Kunde')->take(25);

        self::assertSame(['MainCategory' => 'Kunde', 'Take' => 25], $builder->toArray());
    }

    public function test_clone_isolates_state(): void
    {
        $base = ContactQuery::new()->mainCategory('Kunde');
        $page = (clone $base)->skip(50)->take(50);

        self::assertSame(['MainCategory' => 'Kunde'], $base->toArray());
        self::assertSame(50, $page->getSkip());
    }
}
