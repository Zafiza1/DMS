<?php

namespace App\Domain\Fleet\Enums;

enum VehicleBlockOrigin: string
{
    case Manual = 'manual';
    case Checklist = 'checklist';
    case Migration = 'migration';
}
