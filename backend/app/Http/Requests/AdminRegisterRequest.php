<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminRegisterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'alpha_dash:ascii', 'max:50', Rule::unique('admins', 'username')],
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            // Kiểm tra giới hạn byte của bcrypt và yêu cầu nhập lại bằng password_confirmation.
            'password' => ['required', 'string', 'min:8', 'regex:/\A[^\x00]{1,72}\z/s', 'confirmed'],
            'role' => ['required', Rule::in(['admin', 'editor', 'sale'])],
        ];
    }

    public function messages(): array
    {
        return [
            'username.unique' => 'Tên đăng nhập đã tồn tại.',
        ];
    }
}
