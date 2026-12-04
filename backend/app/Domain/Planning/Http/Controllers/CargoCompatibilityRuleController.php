<?php

namespace App\Domain\Planning\Http\Controllers;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Planning\Enums\RuleSeverity;
use App\Domain\Planning\Http\Resources\CargoCompatibilityRuleResource;
use App\Domain\Planning\Models\CargoCompatibilityRule;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Cargo compatibility matrix (FR-013, APR-0005 D-05). The pair set is fixed by migrations, so
 * there is no create or delete: the Distribution Manager only changes a pair's decision, and every
 * change is audited with its previous values and a mandatory reason.
 */
class CargoCompatibilityRuleController extends Controller
{
    use AuthorizesRequests;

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
            // Leaving "provisional" is the HSE sign-off; the note must name the approval reference.
            'is_provisional' => ['sometimes', 'boolean'],
            'note' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        DB::transaction(function () use ($rule, $data, $request) {
            $locked = CargoCompatibilityRule::query()->lockForUpdate()->findOrFail($rule->id);
            $before = [
                'is_allowed' => $locked->is_allowed,
                'severity' => $locked->severity->value,
                'is_provisional' => $locked->is_provisional,
                'note' => $locked->note,
            ];

            $locked->update($data + ['updated_by' => $request->user()->id]);

            AuditLogger::record('cargo_rule.updated', $locked, $before, [
                'pair' => [$locked->class_a->value, $locked->class_b->value],
            ] + $data);
        });

        return new CargoCompatibilityRuleResource($rule->fresh());
    }
}
