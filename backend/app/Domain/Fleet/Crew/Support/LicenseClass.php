<?php

namespace App\Domain\Fleet\Crew\Support;

/** SIM classes a driver may hold (`crew_members.license_class`, max 10 characters). T-066 compares them with the vehicle. */
final class LicenseClass
{
    public const ALL = ['A', 'B1', 'B2', 'C', 'D', 'A Umum', 'B1 Umum', 'B2 Umum'];
}
