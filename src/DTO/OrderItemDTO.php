<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\DTO;

/**
 * Line item inside an Order payload.
 *
 * Per https://help.dealsandprojects.com/support/solutions/articles/77000433184
 */
final class OrderItemDTO extends AbstractDTO
{
    public function __construct(
        public readonly ?int    $id               = null,
        public readonly ?float  $quantity         = null,
        public readonly ?string $productNumber    = null,
        public readonly ?float  $netSalePrice     = null,
        public readonly ?float  $netPurchasePrice = null,
        public readonly ?float  $grossSalePrice   = null,
        public readonly ?string $designation      = null,
        public readonly ?string $longDescription  = null,
        public readonly ?string $productGroup     = null,
        public readonly ?float  $taxRate          = null,
        public readonly ?string $unit             = null,
        public readonly ?string $itemType         = null,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            id:               self::intOrNull($data, 'Id'),
            quantity:         self::floatOrNull($data, 'Quantity'),
            productNumber:    self::stringOrNull($data, 'ProductNumber'),
            netSalePrice:     self::floatOrNull($data, 'NetSalePrice'),
            netPurchasePrice: self::floatOrNull($data, 'NetPurchasePrice'),
            grossSalePrice:   self::floatOrNull($data, 'GrossSalePrice'),
            designation:      self::stringOrNull($data, 'Designation'),
            longDescription:  self::stringOrNull($data, 'LongDescription'),
            productGroup:     self::stringOrNull($data, 'ProductGroup'),
            taxRate:          self::floatOrNull($data, 'TaxRate'),
            unit:             self::stringOrNull($data, 'Unit'),
            itemType:         self::stringOrNull($data, 'ItemType'),
        );
    }

    public function toArray(): array
    {
        return self::filterOutgoing([
            'Id'               => $this->id,
            'Quantity'         => $this->quantity,
            'ProductNumber'    => $this->productNumber,
            'NetSalePrice'     => $this->netSalePrice,
            'NetPurchasePrice' => $this->netPurchasePrice,
            'GrossSalePrice'   => $this->grossSalePrice,
            'Designation'      => $this->designation,
            'LongDescription'  => $this->longDescription,
            'ProductGroup'     => $this->productGroup,
            'TaxRate'          => $this->taxRate,
            'Unit'             => $this->unit,
            'ItemType'         => $this->itemType,
        ]);
    }
}
