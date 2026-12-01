<?php

namespace App\Features\Support\Enums;

enum UiSurface: string
{
    case PLUS_UPGRADE = 'plus_upgrade';
    case PLUS_EDITION = 'plus_edition';
    case PLUS_ATTRIBUTION = 'plus_attribution';
    case PLUS_SUPPORT = 'plus_support';
    case PLUS_SPONSORSHIP_BAR = 'plus_sponsorship_bar';
    case PLUS_RELEASE_NOTICE = 'plus_release_notice';
}
