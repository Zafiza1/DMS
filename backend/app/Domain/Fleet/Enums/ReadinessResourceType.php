<?php

namespace App\Domain\Fleet\Enums;

enum ReadinessResourceType: string
{
    case Vehicle = 'vehicle';
    case Crew = 'crew';
}
