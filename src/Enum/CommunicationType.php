<?php

declare(strict_types=1);

namespace miralsoft\dealsandprojects\api\Enum;

/**
 * Communication channel types accepted by /api/contact, /api/contactperson
 * and /api/mixed inside the `Communication` object.
 *
 * Callers typically supply values as an object keyed by the enum value, e.g.
 * `{"PhoneMobile": "+49...", "EMailAddress": "..."}`.
 */
enum CommunicationType: string
{
    case PhoneOffice    = 'PhoneOffice';
    case PhoneMobile    = 'PhoneMobile';
    case PhoneHome      = 'PhoneHome';
    case PhoneOther     = 'PhoneOther';
    case FaxOffice      = 'FaxOffice';
    case EMailAddress   = 'EMailAddress';
    case EMailAddress2  = 'EMailAddress2';
    case Homepage       = 'Homepage';
    case Facebook       = 'Facebook';
    case Skype          = 'Skype';
    case Twitter        = 'Twitter';
    case Xing           = 'Xing';
    case GooglePlus     = 'GooglePlus';
    case LinkedIn       = 'LinkedIn';
    case YouTube        = 'YouTube';
}
