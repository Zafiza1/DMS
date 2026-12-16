<?php

namespace App\Domain\Fleet\Crew\Http\Requests;

use App\Domain\Fleet\Models\CrewMember;
use Illuminate\Foundation\Http\FormRequest;

/** `{from, to, reason?}`: inclusive whole days, `to >= from` (the PG CHECK is not on SQLite, so the API enforces it). */
class CrewLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $crew = $this->route('crewMember');

        return $crew instanceof CrewMember && (bool) $this->user()?->can('update', $crew);
    }

    public function rules(): array
    {
        return [
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
