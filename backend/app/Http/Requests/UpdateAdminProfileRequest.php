<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAdminProfileRequest extends FormRequest
{
    // API sửa hồ sơ quản trị hiện chỉ nhận họ tên, tối đa 150 ký tự.
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:150'],
        ];
    }
}
