<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Tự động chuẩn hóa hoặc tạo slug từ name
    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug(
                $this->input('slug') ?: (string) $this->input('name')
            ),
        ]);
    }

    public function rules(): array
    {
        $category = $this->route('category');
        $id = is_object($category)
            ? $category->id
            : ($this->route('id') ?? $category);

        $parentRules = [
            'nullable',
            'integer',
            'exists:categories,id',
        ];

        if ($id !== null) {
            $parentRules[] = Rule::notIn([$id]);
        }

        return [
            'parent_id' => $parentRules,

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'slug' => [
                'required',
                'string',
                'max:170',
                Rule::unique('categories', 'slug')->ignore($id),
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'image' => [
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
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên danh mục.',
            'name.max' => 'Tên danh mục tối đa 150 ký tự.',
            'slug.unique' => 'Slug đã tồn tại, hãy đổi tên hoặc nhập slug khác.',
            'parent_id.exists' => 'Danh mục cha không tồn tại.',
            'parent_id.not_in' => 'Không thể chọn chính danh mục này làm danh mục cha.',
            'status.boolean' => 'Trạng thái chỉ nhận 0 hoặc 1.',
        ];
    }
}
