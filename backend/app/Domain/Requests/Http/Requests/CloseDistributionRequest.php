<?php

namespace App\Domain\Requests\Http\Requests;

use App\Domain\Requests\Http\Requests\Concerns\IndonesianMessages;
use App\Support\BusinessDay;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** `POST /requests/{id}/close` body. What must be given when goods are missing is checked by RequestClosing. */
class CloseDistributionRequest extends FormRequest
{
    use IndonesianMessages;

    public function authorize(): bool
    {
        return $this->user()?->can('close', $this->route('distributionRequest')) === true;
    }

    public function rules(): array
    {
        return [
            'items' => ['present', 'array', 'max:500'],
            'items.*.request_item_id' => ['required', 'uuid', 'distinct'],
            'items.*.delivered_qty' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'remaining' => ['nullable', Rule::in(['replan', 'drop'])],
            'needed_by' => ['nullable', 'required_if:remaining,replan', 'date_format:Y-m-d', 'after_or_equal:'.BusinessDay::today()],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
