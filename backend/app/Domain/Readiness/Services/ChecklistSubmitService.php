<?php

namespace App\Domain\Readiness\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Enums\ReadinessResourceType;
use App\Domain\Fleet\Enums\VehicleBlockOrigin;
use App\Domain\Fleet\Enums\VehicleBlockType;
use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Models\TripReadinessWarning;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\Trip;
use App\Domain\Readiness\Models\ChecklistItem;
use App\Domain\Readiness\Models\TripChecklist;
use App\Domain\Readiness\Models\TripChecklistResult;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use App\Support\Language\Language;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pre-trip checklist of the driver (FR-025a). One per trip and vehicle (CHECKLIST_ALREADY_SUBMITTED). The results
 * snapshot label and critical flag of the template at submit time. A failed critical item opens a `downtime` block
 * (origin `checklist`, from now, open ended) and notifies the Supervisors in the same transaction; a failed
 * non-critical item sets `has_failed_noncritical` (a warning in the start gate) and opens ONE `not_ready` flag per trip
 * (`trip_readiness_warnings`, code CHECKLIST_NONCRITICAL_FAILED) that only a Supervisor clears (T-067 review F1).
 *
 * Called by the field pipeline (T-074, `checklist.submit` event, `$fieldEventId` set) and by the driver endpoint.
 */
class ChecklistSubmitService
{
    /** `trip_readiness_warnings.document` of the checklist flag (the column is varchar(12)). */
    public const FLAG_DOCUMENT = 'checklist';

    public function __construct(private readonly ReadinessNotifier $notifier) {}

    /**
     * @param  list<array{key: string, ok: bool, note?: ?string}>  $answers
     */
    public function submit(Trip $trip, User $actor, array $answers, ?Carbon $clientAt = null, ?string $fieldEventId = null): TripChecklist
    {
        return DB::transaction(function () use ($trip, $actor, $answers, $clientAt, $fieldEventId) {
            $locked = Trip::query()->lockForUpdate()->findOrFail($trip->id);
            $current = $actor->fresh();
            if ($current === null || ! $current->is_active || $locked->driver_id === null || $locked->driver_id !== $current->id) {
                throw ApiProblem::of('FORBIDDEN');
            }
            if (in_array($locked->status, [TripStatus::Cancelled, TripStatus::Closed, TripStatus::Completed, TripStatus::Returned], true)
                || $locked->actual_depart_at !== null) {
                throw ApiProblem::of('TRIP_STATE_INVALID', ['status' => $locked->status->value]);
            }
            if ($locked->vehicle_id === null) {
                throw ValidationException::withMessages(['vehicle_id' => Language::pick('Perjalanan belum punya kendaraan.', 'The trip has no vehicle yet.')]);
            }
            if (TripChecklist::query()->where('trip_id', $locked->id)->where('vehicle_id', $locked->vehicle_id)->exists()) {
                throw ApiProblem::of('CHECKLIST_ALREADY_SUBMITTED');
            }

            $template = ChecklistItem::query()->where('is_active', true)->orderBy('sort_order')->orderBy('item_key')->get()->keyBy('item_key');
            $byKey = [];
            foreach ($answers as $answer) {
                $byKey[$answer['key']] = $answer;
            }
            $unknown = array_diff(array_keys($byKey), $template->keys()->all());
            $missing = array_diff($template->keys()->all(), array_keys($byKey));
            if ($unknown !== [] || $missing !== []) {
                throw ValidationException::withMessages(['items' => Language::pick('Daftar periksa harus memuat semua butir aktif tepat satu kali.', 'The checklist must hold every active item exactly once.')
                    .($missing !== [] ? Language::pick(' Kurang: ', ' Missing: ').implode(', ', $missing).'.' : '')
                    .($unknown !== [] ? Language::pick(' Tidak dikenal: ', ' Unknown: ').implode(', ', $unknown).'.' : '')]);
            }

            $failedCritical = [];
            $failedNoncritical = false;
            $failedNoncriticalLabels = [];
            foreach ($template as $key => $item) {
                if ((bool) $byKey[$key]['ok']) {
                    continue;
                }
                if ($item->critical) {
                    $failedCritical[] = $item->label;
                } else {
                    $failedNoncritical = true;
                    $failedNoncriticalLabels[] = $item->label;
                }
            }

            $checklist = new TripChecklist(['trip_id' => $locked->id, 'vehicle_id' => $locked->vehicle_id, 'client_at' => $clientAt ?? now()]);
            $checklist->forceFill([
                'submitted_by' => $current->id, 'received_at' => now(), 'field_event_id' => $fieldEventId,
                'has_failed_critical' => $failedCritical !== [], 'has_failed_noncritical' => $failedNoncritical,
            ])->save();

            foreach ($template as $key => $item) {
                TripChecklistResult::query()->forceCreate([
                    'trip_checklist_id' => $checklist->id, 'item_key' => $key, 'label' => $item->label, 'critical' => $item->critical,
                    'ok' => (bool) $byKey[$key]['ok'], 'note' => $byKey[$key]['note'] ?? null,
                ]);
            }

            $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($locked->vehicle_id);
            $blockId = null;
            if ($failedCritical !== []) {
                $block = new VehicleBlock([
                    'vehicle_id' => $vehicle->id, 'block_type' => VehicleBlockType::Downtime, 'starts_at' => now(), 'ends_at' => null,
                    'reason' => 'Checklist gagal (kritis): '.implode(', ', $failedCritical), 'trip_checklist_id' => $checklist->id, 'created_by' => $current->id,
                ]);
                $block->origin = VehicleBlockOrigin::Checklist;
                $block->save();
                $blockId = $block->id;
                $vehicle->update(['status' => VehicleStatus::Downtime, 'updated_by' => $current->id]);
                $this->notifier->notifySupervisors('readiness.critical_checklist_failed', [
                    'trip_id' => $locked->id, 'trip_code' => $locked->code, 'vehicle_id' => $vehicle->id, 'plate_no' => $vehicle->plate_no, 'items' => $failedCritical,
                ]);
            }

            $flagId = null;
            if ($failedNoncritical) {
                // One open flag per trip and vehicle (uq_trw_open); a later clear by a Supervisor resolves it.
                $flag = TripReadinessWarning::query()->where('trip_id', $locked->id)->where('resource_id', $vehicle->id)
                    ->where('code', StartGate::WARNING_NONCRITICAL)->where('document', self::FLAG_DOCUMENT)->whereNull('resolved_at')->first()
                    ?? TripReadinessWarning::query()->create([
                        'trip_id' => $locked->id, 'resource_type' => ReadinessResourceType::Vehicle, 'resource_id' => $vehicle->id,
                        'code' => StartGate::WARNING_NONCRITICAL, 'document' => self::FLAG_DOCUMENT, 'raised_at' => now(),
                    ]);
                $flagId = $flag->id;
            }

            AuditLogger::record('readiness.checklist_submitted', $checklist, null, [
                'trip' => $locked->code, 'vehicle_id' => $vehicle->id, 'failed_critical' => $failedCritical, 'failed_noncritical' => $failedNoncriticalLabels,
                'downtime_block' => $blockId, 'not_ready_flag' => $flagId,
            ], $current->id);

            return $checklist->fresh('results');
        });
    }
}
