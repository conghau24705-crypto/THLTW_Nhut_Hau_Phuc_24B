<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class UserAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        return DB::transaction(function () use ($data): JsonResponse {
            // Khóa tài khoản khi kiểm tra trạng thái và cấp token để đồng bộ với luồng khóa tài khoản.
            $user = User::where('email', $data['email'])->lockForUpdate()->first();

            abort_unless($user && Hash::check($data['password'], $user->password), 401, 'Email hoặc mật khẩu không đúng.');
            abort_unless($user->isActive(), 403, 'Tài khoản đã bị khóa.');

            return response()->json([
                'token' => $user->createToken('user-token', ['user:self'])->plainTextToken,
                'token_type' => 'Bearer',
                'user' => new UserResource($user->load('role')),
            ]);
        });
    }

    // Token user:self chỉ cho phép thao tác trên chính tài khoản User đã xác thực.
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('role'));
    }

    // Kết thúc phiên gắn với Bearer token của yêu cầu này.
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        abort_unless($token instanceof PersonalAccessToken, 401, 'Token không hợp lệ.');
        $token->delete();

        return response()->json(['message' => 'Đã đăng xuất.']);
    }
}
