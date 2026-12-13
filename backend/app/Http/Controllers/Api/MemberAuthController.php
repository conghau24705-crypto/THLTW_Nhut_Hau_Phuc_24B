<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\MemberResource;
use App\Models\Member;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class MemberAuthController extends Controller
{
    // Tạo thành viên và trả token sau khi đăng ký thành công.
    public function register(RegisterRequest $request): JsonResponse
    {
        $member = Member::unguarded(
            fn () => Member::create($request->validated())
        );

        $token = $member->createToken('member-token')->plainTextToken;

        return response()->json([
            'message' => 'Đăng ký thành công.',
            'token' => $token,
            'token_type' => 'Bearer',
            'member' => new MemberResource($member->refresh()),
        ], 201);
    }

    // Kiểm tra tài khoản thành viên và cấp Bearer token cho phiên đăng nhập.
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không đúng định dạng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $member = Member::query()->where('email', $data['email'])->first();
        if (! $member || ! Hash::check($data['password'], $member->password)) {
            return response()->json(['message' => 'Email hoặc mật khẩu không đúng.'], 401);
        }

        if ((int) $member->status !== 1) {
            return response()->json(['message' => 'Tài khoản đã bị khóa.'], 403);
        }

        return response()->json([
            'message' => 'Đăng nhập thành công.',
            'token' => $member->createToken('member-token', ['member'])->plainTextToken,
            'token_type' => 'Bearer',
            'member' => new MemberResource($member),
        ]);
    }

    // Trả hồ sơ của thành viên đã được Sanctum và middleware xác nhận.
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'member' => new MemberResource($request->user()),
        ]);
    }

    // Thu hồi đúng token đang dùng, giữ các phiên đăng nhập khác của thành viên.
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            return response()->json(['message' => 'Token không hợp lệ.'], 401);
        }

        $token->delete();

        return response()->json(['message' => 'Đăng xuất thành công.']);
    }
}
