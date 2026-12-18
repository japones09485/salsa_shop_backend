<?php

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;

class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'address_id' => ['nullable', 'integer'],
            'full_name' => ['required_without:address_id', 'string', 'max:150'],
            'phone' => ['required_without:address_id', 'string', 'max:30'],
            'line1' => ['required_without:address_id', 'string', 'max:190'],
            'line2' => ['nullable', 'string', 'max:190'],
            'city' => ['required_without:address_id', 'string', 'max:100'],
            'department' => ['required_without:address_id', 'string', 'max:100'],
        ];
    }
}
