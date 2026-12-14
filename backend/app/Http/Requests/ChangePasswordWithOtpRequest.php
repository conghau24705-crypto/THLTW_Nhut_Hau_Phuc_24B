<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordWithOtpRequest extends FormRequest
{
    // Kiểm tra OTP và mật khẩu mới trước khi xử lý thay đổi tài khoản.
    public function rules(): array
    {
        return [
            'otp' => ['required', 'string', 'regex:/\A[0-9]{6}\z/'],
            'password' => [
                'bail', 'required', 'string', 'min:8', 'confirmed',
                static function (string $attribute, string $value, Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('Mật khẩu tối đa 72 byte và không được chứa ký tự NUL.');
                    }
                },
            ],
        ];
    }
}
