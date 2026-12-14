<?php

namespace App\Http\Requests;

use App\Models\Member;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemberProfileRequest extends FormRequest
{
    /** Chỉ cho phép thành viên đã đăng nhập gửi yêu cầu cập nhật hồ sơ của chính mình. */
    public function authorize(): bool
    {
        return $this->user() instanceof Member;
    }

    /** Khai báo các trường hồ sơ được phép cập nhật và điều kiện kiểm tra dữ liệu. */
    public function rules(): array
    {
        return [
            'full_name' => ['sometimes', 'required', 'string', 'max:150'],
            'email' => ['sometimes', 'email', 'max:150', Rule::in([$this->user()->email])],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'avatar' => ['sometimes', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /** Trả thông báo lỗi tiếng Việt cho dữ liệu hồ sơ không hợp lệ. */
    public function messages(): array
    {
        return [
            'full_name.required' => 'Vui lòng nhập họ tên.',
            'full_name.string' => 'Họ tên phải là chuỗi ký tự.',
            'full_name.max' => 'Họ tên không được vượt quá 150 ký tự.',
            'email.in' => 'Không được thay đổi email.',
            'phone.string' => 'Số điện thoại phải là chuỗi ký tự.',
            'phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
            'address.string' => 'Địa chỉ phải là chuỗi ký tự.',
            'address.max' => 'Địa chỉ không được vượt quá 255 ký tự.',
            'avatar.image' => 'Ảnh đại diện phải là tệp hình ảnh hợp lệ.',
            'avatar.mimes' => 'Ảnh đại diện chỉ được dùng định dạng JPG, JPEG, PNG hoặc WEBP.',
            'avatar.max' => 'Ảnh đại diện không được lớn hơn 2 MB.',
        ];
    }
}
