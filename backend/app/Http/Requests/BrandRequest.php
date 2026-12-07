<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $brand = $this->route('brand');
        $brandId = is_object($brand)
            ? $brand->id
            : ($this->route('id') ?? $brand);

        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('brands', 'slug')->ignore($brandId),
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'logo' => [
                'nullable',
                'string',
                'max:255',
            ],
            'status' => [
                'required',
                'integer',
                Rule::in([0, 1]),
            ],
            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
            ],
            'meta_title' => [
                'nullable',
                'string',
                'max:255',
            ],
            'meta_description' => [
                'nullable',
                'string',
            ],
        ];
    }
}
