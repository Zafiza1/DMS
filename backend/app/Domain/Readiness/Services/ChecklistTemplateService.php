<?php

namespace App\Domain\Readiness\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Models\AppSetting;
use App\Domain\Fleet\Vehicles\Services\VehicleNotifier;
use App\Domain\Readiness\Models\ChecklistItem;
use App\Domain\Readiness\Models\ChecklistItemChange;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use App\Support\Language\Language;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pre-trip checklist template (OQ-3, FR-025a) with the critical-flag four-eyes rule (SOD-18).
 *
 * A Supervisor edits the template. Label, order and (re)activation apply at once. Anything that changes the gate
 * does not: a change of the `critical` flag, deactivating a critical item, or a new item whose flag differs from
 * `app_settings.checklist_critical_default` (decided false) becomes a pending `ChecklistItemChange`. Only another
 * person holding `readiness:checklist-confirm` (Manager) confirms it; the requester never can (DB CHECK as well), and
 * Super Admin holds neither permission. One pending change per item (`uq_cic_pending`); a second critical edit of the
 * same item meanwhile is refused with CRITICAL_CHANGE_NEEDS_MANAGER.
 */
class ChecklistTemplateService
{
    public function __construct(private readonly VehicleNotifier $notifier) {}

    /** @return Collection<int, ChecklistItem> */
    public function items(bool $activeOnly = false)
    {
        return ChecklistItem::query()->when($activeOnly, fn ($q) => $q->where('is_active', true))->orderBy('sort_order')->orderBy('item_key')->get();
    }

    /** @return Collection<int, ChecklistItemChange> */
    public function pendingChanges()
    {
        return ChecklistItemChange::query()->where('status', 'pending')->orderBy('requested_at')->orderBy('id')->get();
    }

    /**
     * @param  list<array<string, mixed>>  $inputs  each: key, and optionally label, sort_order, is_active, critical
     * @return list<ChecklistItemChange> the changes that now wait for a Manager (empty when everything applied)
     */
    public function edit(User $actor, array $inputs): array
    {
        return DB::transaction(function () use ($actor, $inputs) {
            $current = $actor->fresh();
            if ($current === null || ! $current->is_active || ! $current->hasPermission('readiness:checklist-edit')) {
                throw ApiProblem::of('FORBIDDEN');
            }
            $default = (bool) AppSetting::valueOr('checklist_critical_default', false);

            $pending = [];
            $pendingCreates = ChecklistItemChange::query()->where('status', 'pending')->whereNull('item_id')->get()
                ->map(fn (ChecklistItemChange $c) => $c->proposed['item_key'] ?? null)->filter()->all();

            foreach ($inputs as $input) {
                $item = ChecklistItem::query()->where('item_key', $input['key'])->lockForUpdate()->first();
                $change = $item === null
                    ? $this->create($current, $input, $default, $pendingCreates)
                    : $this->update($current, $item, $input);
                if ($change !== null) {
                    $pending[] = $change;
                }
            }

            foreach ($pending as $change) {
                $this->notifier->notifyManagers('readiness.template_change_proposed', [
                    'change_id' => $change->id, 'item_key' => $change->proposed['item_key'] ?? $change->item?->item_key, 'requested_by' => $current->id,
                ]);
            }

            return $pending;
        });
    }

    /** Confirms a pending change as a Manager other than its requester and applies it (SOD-18). */
    public function confirm(ChecklistItemChange $change, User $actor): ChecklistItemChange
    {
        return DB::transaction(function () use ($change, $actor) {
            $locked = ChecklistItemChange::query()->lockForUpdate()->findOrFail($change->id);
            $current = $actor->fresh();
            if ($current === null || ! $current->is_active || ! $current->hasPermission('readiness:checklist-confirm')) {
                throw ApiProblem::of('FORBIDDEN');
            }
            if ($locked->requested_by === $current->id) {
                throw ApiProblem::of('SOD_OWN_CHANGE_REQUEST');
            }
            if ($locked->status !== 'pending') {
                throw ApiProblem::of('CONFLICT');
            }

            $proposed = $locked->proposed;
            if ($locked->kind === 'create') {
                if (ChecklistItem::query()->where('item_key', $proposed['item_key'])->exists()) {
                    throw ApiProblem::of('CONFLICT');
                }
                $item = new ChecklistItem(['item_key' => $proposed['item_key'], 'label' => $proposed['label'], 'sort_order' => $proposed['sort_order'], 'is_active' => true]);
                $item->forceFill(['critical' => (bool) $proposed['critical'], 'updated_by' => $current->id])->save();
                $before = null;
            } else {
                $item = ChecklistItem::query()->lockForUpdate()->findOrFail($locked->item_id);
                $before = ['critical' => $item->critical, 'is_active' => $item->is_active];
                $item->forceFill(array_intersect_key($proposed, array_flip(['critical', 'is_active'])) + ['updated_by' => $current->id])->save();
            }

            $locked->forceFill(['status' => 'confirmed', 'decided_by' => $current->id, 'decided_at' => now()])->save();
            AuditLogger::record('readiness.template_critical_confirmed', $item, $before, [
                'item_key' => $item->item_key, 'critical' => $item->critical, 'is_active' => $item->is_active,
                'change_id' => $locked->id, 'requested_by' => $locked->requested_by, 'confirmed_by' => $current->id,
            ], $current->id);

            return $locked->fresh(['item']);
        });
    }

    /** @param list<string> $pendingCreates */
    private function create(User $actor, array $input, bool $default, array &$pendingCreates): ?ChecklistItemChange
    {
        if (! isset($input['label'])) {
            throw ValidationException::withMessages(['items' => Language::pick("Butir baru '{$input['key']}' perlu nama.", "New item '{$input['key']}' needs a label.")]);
        }
        if (in_array($input['key'], $pendingCreates, true)) {
            throw ApiProblem::of('CRITICAL_CHANGE_NEEDS_MANAGER');
        }
        $sort = $input['sort_order'] ?? ((int) ChecklistItem::query()->max('sort_order') + 10);
        $critical = (bool) ($input['critical'] ?? $default);

        if ($critical !== $default) {
            $change = $this->propose($actor, null, 'create', [
                'item_key' => $input['key'], 'label' => $input['label'], 'sort_order' => $sort, 'critical' => $critical,
            ]);
            $pendingCreates[] = $input['key'];

            return $change;
        }

        $item = new ChecklistItem(['item_key' => $input['key'], 'label' => $input['label'], 'sort_order' => $sort, 'is_active' => true]);
        $item->forceFill(['critical' => $default, 'updated_by' => $actor->id])->save();
        AuditLogger::record('readiness.template_changed', $item, null, $this->snapshot($item), $actor->id);

        return null;
    }

    private function update(User $actor, ChecklistItem $item, array $input): ?ChecklistItemChange
    {
        $before = $this->snapshot($item);
        $immediate = array_intersect_key($input, array_flip(['label', 'sort_order']));
        $proposed = [];

        if (array_key_exists('critical', $input) && (bool) $input['critical'] !== $item->critical) {
            $proposed['critical'] = (bool) $input['critical'];
        }
        if (array_key_exists('is_active', $input) && (bool) $input['is_active'] !== $item->is_active) {
            if (! $input['is_active'] && $item->critical) {
                $proposed['is_active'] = false; // removing a critical item weakens the gate
            } else {
                $immediate['is_active'] = (bool) $input['is_active'];
            }
        }

        if ($proposed !== [] && ChecklistItemChange::query()->where('item_id', $item->id)->where('status', 'pending')->exists()) {
            throw ApiProblem::of('CRITICAL_CHANGE_NEEDS_MANAGER');
        }

        if ($immediate !== []) {
            $item->fill($immediate);
            if ($item->isDirty()) {
                $item->forceFill(['updated_by' => $actor->id])->save();
                AuditLogger::record('readiness.template_changed', $item, $before, $this->snapshot($item), $actor->id);
            }
        }

        return $proposed === [] ? null
            : $this->propose($actor, $item, array_keys($proposed) === ['is_active'] ? 'deactivate' : 'update', $proposed);
    }

    /** @param array<string, mixed> $proposed */
    private function propose(User $actor, ?ChecklistItem $item, string $kind, array $proposed): ChecklistItemChange
    {
        $change = new ChecklistItemChange(['item_id' => $item?->id, 'kind' => $kind, 'proposed' => $proposed]);
        $change->forceFill(['status' => 'pending', 'requested_by' => $actor->id, 'requested_at' => now()])->save();
        AuditLogger::record('readiness.template_changed', $change, $item ? $this->snapshot($item) : null, [
            'proposal' => $proposed, 'change_id' => $change->id, 'status' => 'pending',
        ], $actor->id);

        return $change;
    }

    /** @return array<string, mixed> */
    private function snapshot(ChecklistItem $item): array
    {
        return ['item_key' => $item->item_key, 'label' => $item->label, 'critical' => $item->critical, 'sort_order' => $item->sort_order, 'is_active' => $item->is_active];
    }
}
