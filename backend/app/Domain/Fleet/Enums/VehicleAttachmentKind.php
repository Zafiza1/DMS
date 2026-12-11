<?php

namespace App\Domain\Fleet\Enums;

enum VehicleAttachmentKind: string
{
    case Photo = 'photo';
    case Stnk = 'stnk';
    case Kir = 'kir';
    case Insurance = 'insurance';
    case Contract = 'contract';
    case Other = 'other';
}
