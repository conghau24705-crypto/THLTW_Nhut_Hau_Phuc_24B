<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    // Kiểm tra giá, tồn kho, khóa ngoại và tính duy nhất của slug, SKU khi tạo hoặc sửa.
    public function rules(): array
    {
        $record = $this->route('product');
        $required = $record ? 'filled' : 'required';
        $slug = Rule::unique('products', 'slug');
        $sku = Rule::unique('products', 'sku');
        if ($record) {
            $slug->ignore($record);
            $sku->ignore($record);
        }

        return [
            'name' => [$required, 'string', 'max:200'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:200', $slug],
            'category_id' => [$required, 'integer', Rule::exists('categories', 'id')->withoutTrashed()],
            'brand_id' => ['sometimes', 'nullable', 'integer', Rule::exists('brands', 'id')->withoutTrashed()],
            'sku' => ['sometimes', 'nullable', 'string', 'max:100', $sku],
            'price' => [$required, 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            'sale_price' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            'stock' => ['sometimes', 'nullable', 'integer', 'between:0,2147483647'],
            'image' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_featured' => ['sometimes', 'boolean'],
            'description' => ['sometimes', 'nullable', 'string', 'max:16000'],
            'status' => ['sometimes', 'integer', 'in:0,1'],
            'sort_order' => ['sometimes', 'integer', 'between:0,2147483647'],
            'meta_title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'meta_description' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
