<?php

namespace App\Domain\Planning\Enums;

enum RuleSeverity: string
{
    case Error = 'error';
    case Warning = 'warning';
}
