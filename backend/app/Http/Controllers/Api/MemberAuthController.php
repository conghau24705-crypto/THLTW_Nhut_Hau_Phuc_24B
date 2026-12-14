<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\MemberResource;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\PersonalAccessToken;

class MemberAuthController extends Controller
{
    // POST /api/auth/register: Tạo tài khoản thành viên và trả token.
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

    // POST /api/auth/login: Xác thực thành viên và cấp token Sanctum cho phiên đăng nhập.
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

        // Dùng bảng users trên SQL hiện tại và vẫn hỗ trợ schema có bảng members.
        $member = Schema::hasTable('members')
            ? Member::where('email', $data['email'])->first()
            : User::where('email', $data['email'])
                ->whereHas('role', fn ($query) => $query->whereIn('name', User::rolesForAccountType('member')))
                ->first();
        if (! $member || ! Hash::check($data['password'], $member->password)) {
            return response()->json(['message' => 'Email hoặc mật khẩu không đúng.'], 401);
        }

        if ((int) $member->status !== 1) {
            return response()->json(['message' => 'Tài khoản đã bị khóa.'], 403);
        }

        $token = $member->createToken('member-token', ['member'])->plainTextToken;

        return response()->json([
            'message' => 'Đăng nhập thành công.',
            'token' => $token,
            'token_type' => 'Bearer',
            'member' => new MemberResource($member),
        ]);
    }

    // GET /api/auth/me: Trả hồ sơ thành viên đang đăng nhập qua MemberResource.
    public function me(Request $request): MemberResource
    {
        return new MemberResource($request->user());
    }

    // POST /api/auth/logout: Thu hồi token Sanctum của phiên hiện tại.
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            return response()->json(['message' => 'Token không hợp lệ.'], 401);
        }

        $token->delete();

        return response()->json(['message' => 'Đã đăng xuất.']);
    }
}
