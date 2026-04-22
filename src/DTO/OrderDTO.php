<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\DTO;

use DateTimeImmutable;
use miralsoft\dealsandprojects\api\Enum\OrderType;

/**
 * A document-like commercial record (offer, invoice, delivery note, …).
 *
 * Per:
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433183 (list)
 *  - https://help.dealsandprojects.com/support/solutions/articles/77000433184 (create)
 */
final class OrderDTO extends AbstractDTO
{
    /**
     * @param list<OrderItemDTO>   $items
     * @param array<string, mixed> $customField
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly ?int            $id                     = null,
        public readonly ?OrderType      $orderType              = null,
        public readonly ?string         $orderState             = null,
        public readonly ?string         $subject                = null,
        public readonly ?string         $downloadUrl            = null,
        public readonly ?float          $totalGrossSum          = null,
        public readonly ?float          $totalNetSum            = null,
        public readonly ?string         $introductoryText       = null,
        public readonly ?string         $conclusionText         = null,
        public readonly ?string         $number                 = null,
        public readonly ?DateTimeImmutable $date                = null,
        public readonly ?DateTimeImmutable $timeOfSupply        = null,
        public readonly ?DateTimeImmutable $timeOfSupplyEnd     = null,
        public readonly ?DateTimeImmutable $estimatedConfirmation = null,
        public readonly ?float          $confirmationProbability = null,
        public readonly ?string         $referenceNumber        = null,
        public readonly ?string         $contact                = null,
        public readonly int|string|null $contactId              = null,
        public readonly ?string         $person                 = null,
        public readonly int|string|null $personId               = null,
        public readonly ?string         $deliveryTerms          = null,
        public readonly ?string         $deliveryDate           = null,
        public readonly ?string         $paymentTerms           = null,
        public readonly ?string         $agent                  = null,
        public readonly int|string|null $agentId                = null,
        public readonly array           $items                  = [],
        public readonly array           $customField            = [],
        public readonly array           $raw                    = [],
    ) {}

    public static function fromArray(array $data): static
    {
        $typeRaw  = self::stringOrNull($data, 'OrderType');
        $itemsRaw = self::arrayOrNull($data, 'Items') ?? [];
        $items    = [];
        foreach ($itemsRaw as $row) {
            if (is_array($row)) {
                $items[] = OrderItemDTO::fromArray($row);
            }
        }

        return new self(
            id:                      self::intOrNull($data, 'Id'),
            orderType:               $typeRaw !== null ? OrderType::tryFrom($typeRaw) : null,
            orderState:              self::stringOrNull($data, 'OrderState'),
            subject:                 self::stringOrNull($data, 'Subject'),
            downloadUrl:             self::stringOrNull($data, 'DownloadUrl'),
            totalGrossSum:           self::floatOrNull($data, 'TotalGrossSum'),
            totalNetSum:             self::floatOrNull($data, 'TotalNetSum'),
            introductoryText:        self::stringOrNull($data, 'IntroductoryText'),
            conclusionText:          self::stringOrNull($data, 'ConclusionText'),
            number:                  self::stringOrNull($data, 'Number'),
            date:                    self::dateOrNull($data, 'Date'),
            timeOfSupply:            self::dateOrNull($data, 'TimeOfSupply'),
            timeOfSupplyEnd:         self::dateOrNull($data, 'TimeOfSupplyEnd'),
            estimatedConfirmation:   self::dateOrNull($data, 'EstimatedConfirmation'),
            confirmationProbability: self::floatOrNull($data, 'ConfirmationProbability'),
            referenceNumber:         self::stringOrNull($data, 'ReferenceNumber'),
            contact:                 self::stringOrNull($data, 'Contact'),
            contactId:               self::idOrNull($data, 'ContactId'),
            person:                  self::stringOrNull($data, 'Person'),
            personId:                self::idOrNull($data, 'PersonId'),
            deliveryTerms:           self::stringOrNull($data, 'DeliveryTerms'),
            deliveryDate:            self::stringOrNull($data, 'DeliveryDate'),
            paymentTerms:            self::stringOrNull($data, 'PaymentTerms'),
            agent:                   self::stringOrNull($data, 'Agent'),
            agentId:                 self::idOrNull($data, 'AgentId'),
            items:                   $items,
            customField:             self::stringKeyedMap($data, 'CustomField'),
            raw:                     $data,
        );
    }

    public function toArray(): array
    {
        $items = null;
        if ($this->items !== []) {
            $items = array_map(static fn(OrderItemDTO $i) => $i->toArray(), $this->items);
        }
        return self::filterOutgoing([
            'Id'                      => $this->id,
            'OrderType'               => $this->orderType?->value,
            'OrderState'              => $this->orderState,
            'Subject'                 => $this->subject,
            'DownloadUrl'             => $this->downloadUrl,
            'TotalGrossSum'           => $this->totalGrossSum,
            'TotalNetSum'             => $this->totalNetSum,
            'IntroductoryText'        => $this->introductoryText,
            'ConclusionText'          => $this->conclusionText,
            'Number'                  => $this->number,
            'Date'                    => $this->date,
            'TimeOfSupply'            => $this->timeOfSupply,
            'TimeOfSupplyEnd'         => $this->timeOfSupplyEnd,
            'EstimatedConfirmation'   => $this->estimatedConfirmation,
            'ConfirmationProbability' => $this->confirmationProbability,
            'ReferenceNumber'         => $this->referenceNumber,
            'Contact'                 => $this->contact,
            'ContactId'               => $this->contactId,
            'Person'                  => $this->person,
            'PersonId'                => $this->personId,
            'DeliveryTerms'           => $this->deliveryTerms,
            'DeliveryDate'            => $this->deliveryDate,
            'PaymentTerms'            => $this->paymentTerms,
            'Agent'                   => $this->agent,
            'AgentId'                 => $this->agentId,
            'Items'                   => $items,
            'CustomField'             => $this->customField !== [] ? $this->customField : null,
        ]);
    }
}
