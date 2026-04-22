<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\DTO;

use DateTimeImmutable;

/**
 * A Deals & Projects deal.
 *
 * Per:
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433181 (create)
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433182 (list)
 *
 * Note: {@see $state} is typed as string rather than as the
 * {@see \miralsoft\dealsandprojects\api\Enum\DealState} enum. Like the project endpoint, the
 * server serialises state and stage values in the installation's language on GET, which an
 * enum would silently drop. Callers that want to compare against the canonical English values
 * should pipe `$dto->state` through `DealState::tryFrom(...)` themselves.
 */
final class DealDTO extends AbstractDTO
{
    /**
     * @param array<string, mixed> $customField
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly ?int            $id              = null,
        public readonly ?int            $createdByUserId = null,
        public readonly ?string         $name            = null,
        public readonly ?string         $longDescription = null,
        public readonly ?string         $category        = null,
        /** Configurable label (e.g. "Angebot", "Abschluss") — free-form. */
        public readonly ?string         $stage           = null,
        public readonly ?string         $state           = null,
        public readonly ?string         $customerName    = null,
        public readonly int|string|null $customerId      = null,
        public readonly ?string         $dealOwnerName   = null,
        public readonly int|string|null $dealOwnerId     = null,
        public readonly ?float          $probability     = null,
        public readonly ?DateTimeImmutable $expectedDate = null,
        public readonly ?float          $expectedValue   = null,
        public readonly array           $customField     = [],
        public readonly array           $raw             = [],
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            id:              self::intOrNull($data, 'Id'),
            createdByUserId: self::intOrNull($data, 'CreatedByUserId'),
            name:            self::stringOrNull($data, 'Name'),
            longDescription: self::stringOrNull($data, 'LongDescription'),
            category:        self::stringOrNull($data, 'Category'),
            stage:           self::stringOrNull($data, 'Stage'),
            state:           self::stringOrNull($data, 'State'),
            customerName:    self::stringOrNull($data, 'CustomerName'),
            customerId:      self::idOrNull($data, 'CustomerId'),
            dealOwnerName:   self::stringOrNull($data, 'DealOwnerName'),
            dealOwnerId:     self::idOrNull($data, 'DealOwnerId'),
            probability:     self::floatOrNull($data, 'Probability'),
            expectedDate:    self::dateOrNull($data, 'ExpectedDate'),
            expectedValue:   self::floatOrNull($data, 'ExpectedValue'),
            customField:     self::stringKeyedMap($data, 'CustomField'),
            raw:             $data,
        );
    }

    public function toArray(): array
    {
        return self::filterOutgoing([
            'Id'              => $this->id,
            'CreatedByUserId' => $this->createdByUserId,
            'Name'            => $this->name,
            'LongDescription' => $this->longDescription,
            'Category'        => $this->category,
            'Stage'           => $this->stage,
            'State'           => $this->state,
            'CustomerName'    => $this->customerName,
            'CustomerId'      => $this->customerId,
            'DealOwnerName'   => $this->dealOwnerName,
            'DealOwnerId'     => $this->dealOwnerId,
            'Probability'     => $this->probability,
            'ExpectedDate'    => $this->expectedDate,
            'ExpectedValue'   => $this->expectedValue,
            'CustomField'     => $this->customField !== [] ? $this->customField : null,
        ]);
    }
}
