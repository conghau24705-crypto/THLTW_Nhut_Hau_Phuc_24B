<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordWithOtpRequest;
use App\Models\Admin;
use App\Models\Member;
use App\Models\User;
use App\Services\PasswordOtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PasswordOtpController extends Controller
{
    // Gửi mã đến email đã lưu của tài khoản đang đăng nhập.
    public function sendOtp(Request $request, PasswordOtpService $otp): JsonResponse
    {
        $otp->send($this->account($request));

        return response()->json(['message' => 'Đã gửi mã OTP đến email của tài khoản.'], 202);
    }

    // Xác nhận mã, đổi mật khẩu và yêu cầu đăng nhập lại.
    public function changePassword(ChangePasswordWithOtpRequest $request, PasswordOtpService $otp): JsonResponse
    {
        $data = $request->validated();
        $otp->changePassword($this->account($request), $data['otp'], $data['password']);

        return response()->json(['message' => 'Đổi mật khẩu thành công. Vui lòng đăng nhập lại.']);
    }

    // Chỉ nhận tài khoản thành viên hoặc quản trị viên mà Sanctum đã xác thực.
    private function account(Request $request): Member|Admin|User
    {
        $account = $request->user();
        abort_unless($account instanceof Member || $account instanceof Admin || $account instanceof User, 403);

        return $account;
    }
}
