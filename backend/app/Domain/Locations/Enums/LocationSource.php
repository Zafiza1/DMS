<?php

namespace App\Domain\Locations\Enums;

/** DATABASE-SCHEMA section 4 `locations.source`. */
enum LocationSource: string
{
    case Master = 'master';
    case RequestForm = 'request_form';
    case Migration = 'migration';
}
