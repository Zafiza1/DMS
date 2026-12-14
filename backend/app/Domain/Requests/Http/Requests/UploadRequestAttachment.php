<?php

namespace App\Domain\Requests\Http\Requests;

use App\Domain\Requests\Http\Requests\Concerns\IndonesianMessages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * `POST /requests/{id}/attachments`: shape only. Type, size and count are enforced by `AttachmentService` with
 * dedicated codes (`details[].issue` ATTACHMENT_*); the file arrives as `file`.
 */
class UploadRequestAttachment extends FormRequest
{
    use IndonesianMessages;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file'],
            'purpose' => ['sometimes', 'nullable', 'string', Rule::in(['evidence', 'other'])],
        ];
    }
}
