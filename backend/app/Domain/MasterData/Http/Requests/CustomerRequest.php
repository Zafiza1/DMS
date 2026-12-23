<?php

namespace App\Domain\MasterData\Http\Requests;

use App\Domain\MasterData\Models\Customer;

class CustomerRequest extends MasterRecordRequest
{
    protected function modelClass(): string
    {
        return Customer::class;
    }

    protected function parameter(): string
    {
        return 'customer';
    }

    protected function identifier(): string
    {
        return 'code';
    }

    protected function fields(string $required): array
    {
        return [
            'name' => [$required, 'string', 'max:200'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:80'],
            'region' => ['nullable', 'string', 'max:80'],
            'erp_partner_code' => ['nullable', 'string', 'max:60', $this->unique('erp_partner_code')],
        ];
    }
}
