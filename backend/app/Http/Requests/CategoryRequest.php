<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Quyền admin do middleware kiểm tra
        return true;
    }

    // Chuẩn hóa slug trước khi kiểm tra dữ liệu
    protected function prepareForValidation(): void
    {
        $slug = $this->input('slug') ?: $this->input('name');

        if (is_string($slug)) {
            $this->merge(['slug' => Str::slug($slug)]);
        }
    }

    public function rules(): array
    {
        // Lấy ID danh mục khi cập nhật
        $id = $this->route('category')?->id;
        $presence = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];

        // Kiểm tra danh mục cha
        $parentRules = [
            'nullable',
            'integer',
            Rule::exists('categories', 'id')
                ->whereNull('deleted_at'),
        ];

        // Không cho phép chọn chính nó làm danh mục cha
        if ($id !== null) {
            $parentRules[] = Rule::notIn([$id]);
        }

        return [
            'parent_id' => $parentRules,

            'name' => [
                ...$presence,
                'string',
                'max:150'
            ],

            // Kiểm tra trùng slug, kể cả danh mục đã xóa mềm
            'slug' => [
                ...$presence,
                'string',
                'max:170',
                Rule::unique('categories', 'slug')->ignore($id)
            ],

            'description' => [
                'nullable',
                'string'
            ],

            'image' => [
                'nullable',
                'string',
                'max:255'
            ],

            'sort_order' => [
                'sometimes',
                'integer',
                'min:0'
            ],

            'status' => [
                'sometimes',
                'boolean'
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên danh mục.',
            'name.string' => 'Tên danh mục phải là chuỗi ký tự.',
            'name.max' => 'Tên danh mục tối đa 150 ký tự.',

            'slug.required' => 'Vui lòng nhập slug hợp lệ.',
            'slug.string' => 'Slug phải là chuỗi ký tự.',
            'slug.max' => 'Slug tối đa 170 ký tự.',
            'slug.unique' => 'Slug đã tồn tại trong danh sách hoặc thùng rác.',

            'parent_id.integer' => 'ID danh mục cha phải là số nguyên.',
            'parent_id.exists' => 'Danh mục cha không tồn tại hoặc đã bị xóa mềm.',
            'parent_id.not_in' => 'Không thể chọn chính danh mục này làm danh mục cha.',

            'description.string' => 'Mô tả phải là chuỗi ký tự.',

            'image.string' => 'Đường dẫn hình ảnh phải là chuỗi ký tự.',
            'image.max' => 'Đường dẫn hình ảnh tối đa 255 ký tự.',

            'sort_order.integer' => 'Thứ tự hiển thị phải là số nguyên.',
            'sort_order.min' => 'Thứ tự hiển thị không được nhỏ hơn 0.',

            'status.boolean' => 'Trạng thái chỉ nhận 0 hoặc 1.',
        ];
    }
}
