<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Enum;

/**
 * Contact / person gender, as accepted by /api/contact, /api/contactperson
 * and /api/mixed. `Organization` is used when the record represents a company
 * rather than a natural person.
 */
enum Gender: string
{
    case Organization = 'Organization';
    case Male         = 'Male';
    case Female       = 'Female';
}
