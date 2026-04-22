<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Tests\Unit\DTO;

use miralsoft\dealsandprojects\api\DTO\OrderDTO;
use miralsoft\dealsandprojects\api\DTO\OrderItemDTO;
use miralsoft\dealsandprojects\api\Enum\OrderType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(OrderDTO::class)]
#[CoversClass(OrderItemDTO::class)]
final class OrderDTOTest extends TestCase
{
    public function test_items_are_hydrated_as_dtos(): void
    {
        $dto = OrderDTO::fromArray([
            'Id'        => 1,
            'Subject'   => 'API Test',
            'OrderType' => 'Invoice',
            'Contact'   => 'geyer@meier.com',
            'Items'     => [
                ['Quantity' => 2, 'ProductNumber' => 'A01'],
                [
                    'NetPurchasePrice' => 2.99,
                    'NetSalePrice'     => 3.99,
                    'Quantity'         => 3,
                    'Designation'      => 'Spezielle Dienstleistung',
                    'TaxRate'          => 19,
                    'Unit'             => 'Stück',
                    'ProductGroup'     => 'Dienstleistungen',
                    'LongDescription'  => "Erste Zeile\r\nZweite Zeile",
                ],
            ],
        ]);

        self::assertSame(OrderType::Invoice, $dto->orderType);
        self::assertCount(2, $dto->items);
        self::assertInstanceOf(OrderItemDTO::class, $dto->items[0]);
        self::assertSame(2.0, $dto->items[0]->quantity);
        self::assertSame(3.99, $dto->items[1]->netSalePrice);
        self::assertSame('Stück', $dto->items[1]->unit);
    }

    public function test_to_array_round_trips_items(): void
    {
        $dto = OrderDTO::fromArray([
            'Subject'   => 'Demo',
            'OrderType' => 'Offer',
            'Items'     => [['Quantity' => 5, 'Designation' => 'Rabatt']],
        ]);

        $out = $dto->toArray();

        self::assertSame('Offer', $out['OrderType']);
        self::assertCount(1, $out['Items']);
        self::assertSame(5.0, $out['Items'][0]['Quantity']);
        self::assertSame('Rabatt', $out['Items'][0]['Designation']);
    }

    public function test_unknown_order_type_maps_to_null(): void
    {
        $dto = OrderDTO::fromArray(['Subject' => 'x', 'OrderType' => 'NotReal']);

        self::assertNull($dto->orderType);
    }
}
