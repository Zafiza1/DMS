<?php

namespace App\Domain\Planning\Http\Controllers;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Planning\Enums\RuleSeverity;
use App\Domain\Planning\Http\Resources\CargoCompatibilityRuleResource;
use App\Domain\Planning\Models\CargoCompatibilityRule;
use App\Domain\Requests\Enums\CargoClass;
use App\Support\Language\Language;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Cargo compatibility matrix (FR-013; APR-0005 D-05; APR-0006). The pair set is fixed by migrations,
 * so there is no create or delete: the Distribution Manager only changes a pair's decision.
 *
 * Governance (APR-0006):
 * - relaxing a pair that involves gas or hazardous cargo needs an HSE approval reference in the note;
 * - clearing `is_provisional` (HSE sign-off) needs an HSE reference;
 * - any change of `is_allowed`/`severity` without an HSE reference makes the rule provisional again.
 * Every change is audited with the previous values.
 */
class CargoCompatibilityRuleController extends Controller
{
    use AuthorizesRequests;

    public const HSE_REFERENCE = '/\bHSE-\d{4}-\d{3,}\b/';

    /** Classes whose pairs may only be relaxed with an HSE reference. */
    public const HAZARD_CLASSES = [CargoClass::PressurizedGas, CargoClass::LiquidGas, CargoClass::Hazardous];

    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', CargoCompatibilityRule::class);

        return CargoCompatibilityRuleResource::collection(
            CargoCompatibilityRule::query()->orderBy('class_a')->orderBy('class_b')->get()
        );
    }

    public function update(Request $request, CargoCompatibilityRule $rule): CargoCompatibilityRuleResource
    {
        $this->authorize('update', $rule);

        $data = $request->validate([
            'is_allowed' => ['sometimes', 'boolean'],
            'severity' => ['sometimes', Rule::enum(RuleSeverity::class)],
            'is_provisional' => ['sometimes', 'boolean'],
            'note' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        // The `boolean` rule accepts 1/0/"1"/"0"; the HSE gate and the audit must see real booleans (SEC-01).
        foreach (['is_allowed', 'is_provisional'] as $flag) {
            if (array_key_exists($flag, $data)) {
                $data[$flag] = filter_var($data[$flag], FILTER_VALIDATE_BOOLEAN);
            }
        }

        DB::transaction(function () use ($rule, $data, $request) {
            $locked = CargoCompatibilityRule::query()->lockForUpdate()->findOrFail($rule->id);
            $hasHseReference = (bool) preg_match(self::HSE_REFERENCE, $data['note']);
            $changes = $this->governedChanges($locked, $data, $hasHseReference);

            $before = [
                'is_allowed' => $locked->is_allowed,
                'severity' => $locked->severity->value,
                'is_provisional' => $locked->is_provisional,
                'note' => $locked->note,
            ];

            $locked->update($changes + ['note' => $data['note'], 'updated_by' => $request->user()->id]);

            AuditLogger::record('cargo_rule.updated', $locked, $before, [
                'pair' => [$locked->class_a->value, $locked->class_b->value],
                'hse_reference' => $hasHseReference,
            ] + $changes + ['note' => $data['note']]);
        });

        return new CargoCompatibilityRuleResource($rule->fresh());
    }

    /**
     * Applies APR-0006 to the requested values and returns what will actually be stored.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function governedChanges(CargoCompatibilityRule $rule, array $data, bool $hasHseReference): array
    {
        $changes = array_intersect_key($data, array_flip(['is_allowed', 'severity', 'is_provisional']));

        $allowing = ($changes['is_allowed'] ?? false) === true && ! $rule->is_allowed;
        $downgrading = ($changes['severity'] ?? null) === RuleSeverity::Warning->value && $rule->severity === RuleSeverity::Error;
        $involvesHazard = in_array($rule->class_a, self::HAZARD_CLASSES, true) || in_array($rule->class_b, self::HAZARD_CLASSES, true);

        if ($involvesHazard && ($allowing || $downgrading) && ! $hasHseReference) {
            throw ValidationException::withMessages([
                'note' => Language::pick('Melonggarkan pasangan muatan gas atau berbahaya butuh nomor persetujuan HSE (mis. HSE-2026-001) di catatan.', 'Relaxing a gas or hazardous cargo pair requires an HSE approval reference (e.g. HSE-2026-001) in the note.'),
            ]);
        }

        if (($changes['is_provisional'] ?? null) === false && ! $hasHseReference) {
            throw ValidationException::withMessages([
                'note' => Language::pick('Menandai aturan sebagai disetujui HSE (bukan sementara) butuh nomor persetujuan HSE di catatan.', 'Marking a rule as HSE-approved (not provisional) requires an HSE approval reference in the note.'),
            ]);
        }

        $decisionChanged = (array_key_exists('is_allowed', $changes) && $changes['is_allowed'] !== $rule->is_allowed)
            || (array_key_exists('severity', $changes) && $changes['severity'] !== $rule->severity->value);

        if ($decisionChanged && ! $hasHseReference) {
            $changes['is_provisional'] = true; // a changed decision is no longer the HSE-approved one
        }

        return $changes;
    }
}
