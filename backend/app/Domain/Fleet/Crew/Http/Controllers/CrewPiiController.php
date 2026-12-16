<?php

namespace App\Domain\Fleet\Crew\Http\Controllers;

use App\Domain\Fleet\Crew\Services\CrewPiiRevealer;
use App\Domain\Fleet\Crew\Support\PiiMask;
use App\Domain\Fleet\Models\CrewMember;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

/** `POST /crew/{id}/reveal`: the audited, rate-limited unmask of one KTP or SIM number (PC-03). */
class CrewPiiController extends Controller
{
    use AuthorizesRequests;

    public function reveal(Request $request, CrewMember $crewMember, CrewPiiRevealer $revealer): JsonResponse
    {
        $this->authorize('revealPii', $crewMember);
        $data = $request->validate(['field' => ['required', 'string', Rule::in(PiiMask::FIELDS)]]);

        $value = $revealer->reveal($request->user(), $crewMember, $data['field']);

        return response()->json(['data' => ['id' => $crewMember->id, 'field' => $data['field'], 'value' => $value]])
            ->header('Cache-Control', 'no-store, private');
    }
}
