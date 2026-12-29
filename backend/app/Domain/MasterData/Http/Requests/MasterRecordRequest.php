<?php

namespace App\Domain\MasterData\Http\Requests;

use App\Support\Language\Language;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/** Shared by the customer and employee masters: POST creates, PATCH edits; the identifier never changes after creation. */
abstract class MasterRecordRequest extends FormRequest
{
    /** @return class-string<Model> */
    abstract protected function modelClass(): string;

    /** Route parameter and identifier column. */
    abstract protected function parameter(): string;

    abstract protected function identifier(): string;

    /** @return array<string, mixed> */
    abstract protected function fields(string $required): array;

    public function authorize(): bool
    {
        $record = $this->record();

        return (bool) ($record === null ? $this->user()?->can('create', $this->modelClass()) : $this->user()?->can('update', $record));
    }

    public function rules(): array
    {
        $editing = $this->record() !== null;

        return $this->fields($editing ? 'sometimes' : 'required') + [
            $this->identifier() => $editing ? ['prohibited'] : ['required', 'string', 'max:30', 'regex:/^[A-Z0-9][A-Z0-9._\/-]*$/', $this->unique($this->identifier())],
            'email' => ['nullable', 'string', 'email', 'max:190'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => $editing ? ['sometimes', 'boolean'] : ['prohibited'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Identifiers are stored upper-case, so CUST-1 and cust-1 cannot both exist.
        $value = $this->input($this->identifier());
        if (is_string($value)) {
            $this->merge([$this->identifier() => strtoupper(trim($value))]);
        }
    }

    public function messages(): array
    {
        return [
            '*.required' => Language::pick('Wajib diisi.', 'Required.'),
            '*.unique' => Language::pick('Kode ini sudah dipakai.', 'This code is already in use.'),
            '*.regex' => Language::pick('Hanya huruf, angka, titik, garis miring, garis bawah atau strip.', 'Only letters, digits, dots, slashes, underscores or hyphens.'),
            '*.email' => Language::pick('Format email tidak valid.', 'Invalid email format.'),
        ];
    }

    protected function unique(string $column): Unique
    {
        return Rule::unique($this->modelClass(), $column)->ignore($this->record());
    }

    protected function record(): ?Model
    {
        $record = $this->route($this->parameter());

        return $record instanceof Model ? $record : null;
    }
}
