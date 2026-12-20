<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCartItemRequest extends FormRequest
{
    // Khi thêm hàng, người dùng gửi product_id để chọn sản phẩm và quantity để chọn số lượng thêm.
    // Laravel từ chối dữ liệu thiếu hoặc số lượng nhỏ hơn 1 trước khi vào controller.
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ];
    }
}
