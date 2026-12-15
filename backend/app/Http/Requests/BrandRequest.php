<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class BrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Tự động chuẩn hóa hoặc tạo slug từ name
    protected function prepareForValidation(): void
    {
        $slug = $this->input('slug') ?: $this->input('name');

        if (is_string($slug)) {
            $this->merge(['slug' => Str::slug($slug)]);
        }
    }

    public function rules(): array
    {
        $brand = $this->route('brand');

        $id = is_object($brand)
            ? $brand->id
            : ($this->route('id') ?? $brand);

        $presence = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];

        return [
            'name' => [
                ...$presence,
                'string',
                'max:150',
            ],

            'slug' => [
                ...$presence,
                'string',
                'max:170',
                Rule::unique('brands', 'slug')->ignore($id),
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

            'sort_order' => [
                'sometimes',
                'integer',
                'min:0',
            ],

            'status' => [
                'sometimes',
                'boolean',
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

    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên thương hiệu.',
            'name.max' => 'Tên thương hiệu tối đa 150 ký tự.',
            'slug.unique' => 'Slug thương hiệu đã tồn tại, hãy đổi tên hoặc nhập slug khác.',
            'sort_order.integer' => 'Thứ tự sắp xếp phải là số nguyên.',
            'sort_order.min' => 'Thứ tự sắp xếp phải lớn hơn hoặc bằng 0.',
            'status.boolean' => 'Trạng thái chỉ nhận 0 hoặc 1.',
        ];
    }
}
