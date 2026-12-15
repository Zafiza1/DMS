<?php

namespace App\Domain\Fleet\Vehicles\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Enums\VehicleBlockOrigin;
use App\Domain\Fleet\Enums\VehicleBlockType;
use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Fleet\Vehicles\Exceptions\VehicleProblem;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Date-scoped maintenance and downtime of a vehicle (DATABASE-SCHEMA 5.2, API-SPEC 5.4, SOD-09).
 * The PostgreSQL-only CHECKs (`ends_at > starts_at`, clear note) are enforced here too so SQLite behaves the same.
 * Who may create or clear downtime is decided by the policy before these methods are called.
 */
class VehicleBlockService
{
    public const MIN_CLEAR_NOTE = 10;

    public function __construct(private readonly VehicleNotifier $notifier) {}

    /** Active downtime blocks (not cleared), the set `DOWNTIME_ACTIVE` and the start gate read. */
    public function activeDowntime(Vehicle $vehicle)
    {
        return VehicleBlock::query()->where('vehicle_id', $vehicle->id)->where('block_type', VehicleBlockType::Downtime->value)->active();
    }

    /** Creates a manual maintenance or downtime block and mirrors the display status on the vehicle. */
    public function create(Vehicle $vehicle, VehicleBlockType $type, ?Carbon $from, ?Carbon $to, string $reason, User $actor): VehicleBlock
    {
        $from ??= now();

        return DB::transaction(function () use ($vehicle, $type, $from, $to, $reason, $actor) {
            $block = new VehicleBlock(['vehicle_id' => $vehicle->id, 'block_type' => $type, 'starts_at' => $from, 'ends_at' => $to, 'reason' => $reason, 'created_by' => $actor->id]);
            $block->origin = VehicleBlockOrigin::Manual;
            $block->save();
            $vehicle->update(['status' => $type === VehicleBlockType::Downtime ? VehicleStatus::Downtime : VehicleStatus::Maintenance, 'updated_by' => $actor->id]);
            AuditLogger::record($type === VehicleBlockType::Downtime ? 'vehicle.downtime_created' : 'vehicle.maintenance_created', $vehicle, null, [
                'block_id' => $block->id, 'type' => $type->value, 'from' => $from->toIso8601String(), 'to' => $to?->toIso8601String(), 'reason' => $reason,
            ]);

            return $block;
        });
    }

    /** Clears the active maintenance blocks (status `available`). Downtime is refused: it has its own endpoint. */
    public function makeAvailable(Vehicle $vehicle, User $actor, ?string $note): void
    {
        if ($this->activeDowntime($vehicle)->exists()) {
            throw VehicleProblem::downtimeActive();
        }
        VehicleBlock::query()->where('vehicle_id', $vehicle->id)->active()->update([
            'cleared_at' => now(), 'cleared_by' => $actor->id, 'clear_note' => $note ?: 'Set available by status change',
        ]);
    }

    /** Clears every active downtime block of the vehicle; the Manager is notified (SOD-09). */
    public function clearDowntime(Vehicle $vehicle, ?string $note, User $actor): int
    {
        $note = trim((string) $note);
        if (mb_strlen($note) < self::MIN_CLEAR_NOTE) {
            throw VehicleProblem::noteRequired();
        }

        return DB::transaction(function () use ($vehicle, $note, $actor) {
            $blocks = $this->activeDowntime($vehicle)->orderBy('starts_at')->orderBy('id')->get();
            if ($blocks->isEmpty()) {
                throw VehicleProblem::notInDowntime();
            }
            VehicleBlock::query()->whereIn('id', $blocks->modelKeys())->update(['cleared_at' => now(), 'cleared_by' => $actor->id, 'clear_note' => $note]);
            if ($vehicle->status === VehicleStatus::Downtime) {
                $vehicle->update(['status' => VehicleStatus::Available, 'updated_by' => $actor->id]);
            }
            AuditLogger::record('vehicle.downtime_cleared', $vehicle, ['status' => VehicleStatus::Downtime->value, 'blocks' => $blocks->modelKeys()], ['status' => $vehicle->status->value, 'note' => $note]);
            $this->notifier->notifyManagers('vehicle.downtime_cleared', ['vehicle_id' => $vehicle->id, 'plate_no' => $vehicle->plate_no, 'cleared_by' => $actor->id]);

            return $blocks->count();
        });
    }
}
