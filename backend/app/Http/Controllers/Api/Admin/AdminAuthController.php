<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminResource;
use App\Models\Admin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AdminAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Vui lòng nhập tên đăng nhập.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $admin = Admin::where('username', $data['username'])->first();

        if (! $admin || ! Hash::check($data['password'], $admin->password)) {
            return response()->json(['message' => 'Tên đăng nhập hoặc mật khẩu không đúng.'], 401);
        }

        if ((int) $admin->status !== 1) {
            return response()->json(['message' => 'Tài khoản đã bị khóa.'], 403);
        }

        // Lưu lần đăng nhập và cấp token trong cùng giao dịch.
        $token = DB::transaction(function () use ($admin): string {
            $admin->last_login = now();
            $admin->save();

            // Quyền danh mục cấp theo vai trò. Chỉ vai trò admin có quyền quản lý User.
            $abilities = ['admin'];
            if (in_array($admin->role, ['admin', 'editor', 'catalog-admin'], true)) {
                $abilities[] = 'catalog:manage';
            }
            if ($admin->role === 'admin') {
                $abilities[] = 'users:manage';
            }

            return $admin->createToken('admin-token', $abilities)->plainTextToken;
        });

        return response()->json([
            'message' => 'Đăng nhập thành công.',
            'token' => $token,
            'token_type' => 'Bearer',
            'admin' => new AdminResource($admin),
        ]);
    }

    // Dùng tài khoản đã được Sanctum xác thực để trả hồ sơ quản trị.
    public function me(Request $request): AdminResource
    {
        return new AdminResource($request->user());
    }

    // Thu hồi token của phiên hiện tại, giữ các phiên khác của tài khoản.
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
