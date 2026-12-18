<?php

namespace App\Http\Requests\Catalog;

use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string'],
            'artist' => ['nullable', 'string', 'max:190'],
            'release_year' => ['nullable', 'integer', 'min:1900', 'max:' . (date('Y') + 1)],
            'label' => ['nullable', 'string', 'max:190'],
            'youtube_url' => [
                'nullable', 'string', 'max:255',
                'regex:#^https?://(www\.)?(youtube\.com/(watch\?v=|embed/|shorts/)|youtu\.be/)[\w-]{11}#i',
            ],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'shipping_cost_national' => ['nullable', 'numeric', 'min:0'],
            'shipping_cost_international' => ['nullable', 'numeric', 'min:0'],
            'category_id' => ['required', 'exists:categories,id'],
            'genre_id' => ['nullable', 'exists:genres,id'],
            'type' => ['required', 'in:fisico,digital,boleta'],
            'condition' => ['nullable', 'in:nuevo,casi_nuevo,muy_bueno_plus,muy_bueno,bueno,regular'],
            'is_featured' => ['sometimes', 'boolean'],
        ];
    }
}
