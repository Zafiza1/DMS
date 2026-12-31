<?php

namespace App\Domain\Planning\Constraints;

use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Models\CrewLeave;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Fleet\Vehicles\Support\DocumentStatus;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Support\BusinessDay;
use App\Support\Language\Language;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Resource eligibility of a trip (FR-025, SYSTEM-FLOW 7.2, API-SPEC 4a B), shared by the constraint engine
 * (validate / submit / approve) and the daily readiness re-check, so both always agree.
 *
 * - Vehicle: `retired` or a block overlapping any trip day (VEHICLE_BLOCKED); STNK, KIR, insurance and the rental
 *   contract end (VEHICLE_DOCUMENT_EXPIRED, valid through the expiry date inclusive; a multi-day trip is checked on its last
 *   date); a rental contract that starts after the first trip date (VEHICLE_DOCUMENT_EXPIRED, `CONTRACT_NOT_STARTED`).
 * - Crew: leave overlapping the trip dates (CREW_ON_LEAVE); the driver's SIM expiry (CREW_DOCUMENT_EXPIRED) and a SIM
 *   class that differs from `vehicles.required_license_class` (CREW_DOCUMENT_EXPIRED, `details.issue = SIM_CLASS_MISMATCH`;
 *   exact match only until the fleet team answers OQ-S6-5).
 * - A document that is still valid but expires within the warning window (`app_settings.document_warning_days`,
 *   default 30, OQ-4) of the trip's last date gives the DOCUMENT_EXPIRING warning.
 * A document without a recorded expiry date is not tracked and never blocks.
 *
 * Every violation carries `context.resource_type`, `resource_id`, `document` and `expires_on` so the re-check can
 * turn it into a `trip_readiness_warnings` row without parsing messages.
 */
class EligibilityRules
{
    public const DOC_STNK = 'stnk';

    public const DOC_KIR = 'kir';

    public const DOC_INSURANCE = 'insurance';

    public const DOC_CONTRACT = 'contract';

    public const DOC_SIM = 'sim';

    public const DOC_SIM_CLASS = 'sim_class';

    public const DOC_LEAVE = 'leave';

    public const DOC_BLOCK = 'block';

    /**
     * Needs `vehicle` and `crew.member` loaded on the trip (the engine and the re-check both do).
     *
     * @return Collection<int, ConstraintViolation>
     */
    public function check(Trip $trip): Collection
    {
        $violations = collect();
        [$first, $last] = $this->tripDates($trip);
        $window = DocumentStatus::windowDays();

        if ($trip->vehicle !== null) {
            $this->checkVehicle($trip, $trip->vehicle, $first, $last, $window, $violations);
        }

        foreach ($trip->crew->sortBy('member.name') as $assignment) {
            $this->checkCrewMember($trip, $assignment, $trip->vehicle, $first, $last, $window, $violations);
        }

        return $violations;
    }

    /** First and last calendar day the trip occupies resources. @return array{0: Carbon, 1: Carbon} */
    private function tripDates(Trip $trip): array
    {
        $first = $trip->trip_date->copy()->startOfDay();
        $last = $first->copy();
        foreach ([$trip->planned_arrival_at, $trip->planned_return_at] as $at) {
            if ($at !== null && BusinessDay::dateOf($at) > $last->toDateString()) {
                $last = Carbon::parse(BusinessDay::dateOf($at));
            }
        }

        return [$first, $last];
    }

    private function checkVehicle(Trip $trip, Vehicle $vehicle, Carbon $first, Carbon $last, int $window, Collection $out): void
    {
        $context = ['resource_type' => 'vehicle', 'resource_id' => $vehicle->id, 'vehicle_id' => $vehicle->id];

        // Every day of the trip counts (SYSTEM-FLOW 7.2), not only the first: blocks overlapping [first, last + 1 day).
        $block = $this->blockOverlapping($vehicle, $first, $last);
        if ($vehicle->status === VehicleStatus::Retired || $block !== null) {
            $reason = $vehicle->status === VehicleStatus::Retired ? $vehicle->status->value : $block->block_type->value;
            $out->push($this->error($trip, ViolationCode::VEHICLE_BLOCKED,
                Language::pick("memakai {$vehicle->plate_no} yang ".Language::term($reason), "uses {$vehicle->plate_no}, which is ".Language::term($reason)),
                $context + ['document' => self::DOC_BLOCK, 'expires_on' => null]));
        }

        // A rental contract must already run on the first trip date; its end is checked with the documents below.
        if ($vehicle->contract_from !== null && $vehicle->contract_from->copy()->startOfDay()->greaterThan($first)) {
            $out->push($this->error($trip, ViolationCode::VEHICLE_DOCUMENT_EXPIRED,
                Language::pick("memakai {$vehicle->plate_no} yang kontrak sewanya baru mulai {$vehicle->contract_from->format('d-m-Y')}", "uses {$vehicle->plate_no}, whose rental contract starts on {$vehicle->contract_from->format('d-m-Y')}"),
                $context + ['document' => self::DOC_CONTRACT, 'expires_on' => null,
                    'details' => ['issue' => 'CONTRACT_NOT_STARTED', 'starts_on' => $vehicle->contract_from->toDateString()]]));
        }

        $documents = [
            self::DOC_STNK => $vehicle->stnk_expires_on,
            self::DOC_KIR => $vehicle->kir_expires_on,
            self::DOC_INSURANCE => $vehicle->insurance_expires_on,
            self::DOC_CONTRACT => $vehicle->contract_to,
        ];
        foreach ($documents as $document => $expiresOn) {
            $finding = $this->documentFinding($expiresOn, $last, $window);
            if ($finding === null) {
                continue;
            }
            $label = Language::pick(Language::term($document).' '.$vehicle->plate_no, Language::term($document).' of '.$vehicle->plate_no);
            $out->push($this->documentViolation($trip, $finding, ViolationCode::VEHICLE_DOCUMENT_EXPIRED, $label,
                $context + ['document' => $document, 'expires_on' => $expiresOn->toDateString()]));
        }
    }

    private function checkCrewMember(Trip $trip, TripCrew $assignment, ?Vehicle $vehicle, Carbon $first, Carbon $last, int $window, Collection $out): void
    {
        $member = $assignment->member;
        $context = ['resource_type' => 'crew', 'resource_id' => $member->id, 'crew_member_id' => $member->id];

        $leave = CrewLeave::query()
            ->where('crew_member_id', $member->id)
            ->whereDate('from_date', '<=', $last->toDateString())
            ->whereDate('to_date', '>=', $first->toDateString())
            ->orderBy('from_date')
            ->first();
        if ($leave !== null) {
            $out->push($this->error($trip, ViolationCode::CREW_ON_LEAVE,
                Language::pick("membawa {$member->name} yang sedang cuti {$leave->from_date->format('d-m-Y')} sampai {$leave->to_date->format('d-m-Y')}", "has {$member->name}, who is on leave {$leave->from_date->format('d-m-Y')} to {$leave->to_date->format('d-m-Y')}"),
                $context + ['document' => self::DOC_LEAVE, 'expires_on' => null,
                    'from_date' => $leave->from_date->toDateString(), 'to_date' => $leave->to_date->toDateString()]));
        }

        if ($assignment->role->value !== 'driver') {
            return; // helpers need no SIM
        }

        if (blank($member->license_no)) {
            // A driver taken over from the ERP has no licence until the office enters it.
            $out->push($this->error($trip, ViolationCode::CREW_DOCUMENT_EXPIRED,
                Language::pick("memakai sopir {$member->name} yang data SIM-nya belum diisi", "has driver {$member->name}, whose licence has not been entered"),
                $context + ['document' => self::DOC_SIM, 'expires_on' => null, 'details' => ['issue' => 'SIM_MISSING']]));

            return;
        }

        $finding = $this->documentFinding($member->license_expires_on, $last, $window);
        if ($finding !== null) {
            $out->push($this->documentViolation($trip, $finding, ViolationCode::CREW_DOCUMENT_EXPIRED, Language::pick("SIM {$member->name}", "licence of {$member->name}"),
                $context + ['document' => self::DOC_SIM, 'expires_on' => $member->license_expires_on->toDateString()]));
        }

        $required = $vehicle?->required_license_class;
        if ($required !== null && $required !== '' && $member->license_class !== $required) {
            $out->push($this->error($trip, ViolationCode::CREW_DOCUMENT_EXPIRED,
                Language::pick("memakai sopir {$member->name} dengan golongan SIM ".($member->license_class ?? 'kosong').", padahal {$vehicle->plate_no} butuh {$required}", "has driver {$member->name} with licence class ".($member->license_class ?? 'none').", but {$vehicle->plate_no} needs {$required}"),
                $context + ['document' => self::DOC_SIM_CLASS, 'expires_on' => null,
                    'details' => ['issue' => 'SIM_CLASS_MISMATCH', 'required' => $required, 'actual' => $member->license_class]]));
        }
    }

    /** @return array{status: string, daysLeft: int}|null null when valid beyond the window or not tracked */
    private function documentFinding(?Carbon $expiresOn, Carbon $lastDay, int $window): ?array
    {
        if ($expiresOn === null) {
            return null;
        }
        $left = (int) $lastDay->diffInDays($expiresOn->copy()->startOfDay(), false);
        if ($left < 0) {
            return ['status' => DocumentStatus::EXPIRED, 'daysLeft' => $left];
        }

        return $left <= $window ? ['status' => DocumentStatus::EXPIRING, 'daysLeft' => $left] : null;
    }

    /**
     * @param  array{status: string, daysLeft: int}  $finding
     * @param  array<string, mixed>  $context
     */
    private function documentViolation(Trip $trip, array $finding, string $expiredCode, string $label, array $context): ConstraintViolation
    {
        $on = Carbon::parse($context['expires_on'])->format('d-m-Y');
        if ($finding['status'] === DocumentStatus::EXPIRED) {
            return $this->error($trip, $expiredCode, Language::pick("terhalang {$label} yang habis pada {$on}", "has {$label} expired on {$on}"), $context);
        }

        return ConstraintViolation::warning(ViolationCode::DOCUMENT_EXPIRING,
            Language::pick("Perjalanan {$trip->code}: {$label} habis pada {$on}, {$finding['daysLeft']} hari lagi.", "Trip {$trip->code}: {$label} expires on {$on}, in {$finding['daysLeft']} days."),
            'trip', $trip->id, $trip->code, $context + ['days_left' => $finding['daysLeft']]);
    }

    /** The earliest uncleared block overlapping any day of the trip, or null. */
    private function blockOverlapping(Vehicle $vehicle, Carbon $first, Carbon $last): ?VehicleBlock
    {
        return VehicleBlock::query()->where('vehicle_id', $vehicle->id)
            ->overlapping($first, $last->copy()->addDay())
            ->orderBy('starts_at')
            ->first();
    }

    /** @param  array<string, mixed>  $context */
    private function error(Trip $trip, string $code, string $what, array $context): ConstraintViolation
    {
        return ConstraintViolation::error($code, "Trip {$trip->code} {$what}.", 'trip', $trip->id, $trip->code, $context);
    }
}
