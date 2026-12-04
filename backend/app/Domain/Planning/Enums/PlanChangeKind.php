<?php

namespace App\Domain\Planning\Enums;

enum PlanChangeKind: string
{
    case Qty = 'qty';
    case Vehicle = 'vehicle';
    case Split = 'split';
    case Schedule = 'schedule';
    case Crew = 'crew';
    case Other = 'other';
}
