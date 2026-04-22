<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Enum;

/**
 * Valid values for the `State` field of a project, per
 * https://help.dealsandprojects.com/support/solutions/articles/77000433179
 */
enum ProjectState: string
{
    case Setup          = 'Setup';
    case Implementation = 'Implementation';
    case Delivery       = 'Delivery';
    case Billing        = 'Billing';
    case Support        = 'Support';
    case Archived       = 'Archived';
}
