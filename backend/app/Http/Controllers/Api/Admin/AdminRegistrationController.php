<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminRegisterRequest;
use App\Http\Resources\AdminResource;
use App\Models\Admin;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class AdminRegistrationController extends Controller
{
    public function register(AdminRegisterRequest $request): JsonResponse
    {
        // Chỉ nhận dữ liệu đã qua xác thực đầu vào. Model Admin tự băm mật khẩu khi gán.
        $admin = (new Admin())->forceFill($request->validated());

        // Bắt lỗi trùng tên tại CSDL cả khi hai yêu cầu tạo cùng username đồng thời.
        try {
            $admin->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'username' => 'Tên đăng nhập đã tồn tại.',
            ]);
        }

        return (new AdminResource($admin->refresh()))
            ->additional(['message' => 'Tạo tài khoản quản trị thành công.'])
            ->response()
            ->setStatusCode(201);
    }
}
