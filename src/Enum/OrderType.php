<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Enum;

/**
 * Valid values for the `OrderType` field of /api/order.
 *
 * The Deals & Projects "Orders" endpoint is a catch-all for every monetary
 * document type the platform manages — offers, confirmations, invoices,
 * credit notes, delivery notes, supplier invoices, bookings and opportunities.
 */
enum OrderType: string
{
    case Offer            = 'Offer';
    case Confirmation     = 'Confirmation';
    case Invoice          = 'Invoice';
    case DeliveryNote     = 'DeliveryNote';
    case CreditNote       = 'CreditNote';
    case Booking          = 'Booking';
    case IncomingInvoice  = 'IncomingInvoice';
    case Opportunity      = 'Opportunity';
}
