<?php

namespace App\Domain\Fleet\Enums;

enum CrewRole: string
{
    case Driver = 'driver';
    case Helper = 'helper';
    case Crew = 'crew';
}
