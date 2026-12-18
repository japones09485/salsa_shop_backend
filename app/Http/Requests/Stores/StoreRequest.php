<?php

namespace App\Http\Requests\Stores;

use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'city' => ['required', 'string', 'max:100'],
            'department' => ['required', 'string', 'max:100'],
            'avatar_url' => ['nullable', 'string', 'max:255'],
            'banner_url' => ['nullable', 'string', 'max:255'],
            'theme_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'featured_category' => ['nullable', 'in:musica,merch,boleta'],
            'social_links' => ['nullable', 'array'],
            'shipping_cost_national' => ['nullable', 'numeric', 'min:0'],
            'shipping_cost_international' => ['nullable', 'numeric', 'min:0'],
            'shipping_international_negotiable' => ['nullable', 'boolean'],
        ];
    }
}
