<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAdminProfileRequest;
use App\Http\Resources\AdminResource;

class AdminProfileController extends Controller
{
    // Sửa họ tên của quản trị viên đang đăng nhập. Mật khẩu đi qua luồng OTP riêng.
    public function update(UpdateAdminProfileRequest $request): AdminResource
    {
        $admin = $request->user();
        $admin->full_name = $request->validated('full_name');
        $admin->save();

        return new AdminResource($admin);
    }
}
