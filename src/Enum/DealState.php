<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Enum;

/**
 * Valid values for the `State` field of a deal.
 *
 * The Deals & Projects documentation is ambiguous about which values belong
 * to `State` vs the adjacent `Stage` field (the prose says one thing and the
 * example says another). Production installations treat `State` as the
 * lifecycle marker listed here; `Stage` is a free-form, installation-specific
 * label and therefore stays a plain string.
 */
enum DealState: string
{
    case Open  = 'Open';
    case Pause = 'Pause';
    case Won   = 'Won';
    case Lost  = 'Lost';
}
