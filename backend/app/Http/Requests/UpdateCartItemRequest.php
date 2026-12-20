<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCartItemRequest extends FormRequest
{
    // ID dòng hàng nằm trong URL. Phần dữ liệu gửi lên chỉ cần quantity là số lượng mới, từ 1 trở lên.
    public function rules(): array
    {
        return ['quantity' => ['required', 'integer', 'min:1', 'max:2147483647']];
    }
}
