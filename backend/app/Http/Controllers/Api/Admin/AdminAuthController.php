<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminResource;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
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

        // Dùng username và role_id có sẵn nếu database quản lý tài khoản trong users.
        $admin = Schema::hasTable('admins')
            ? Admin::where('username', $data['username'])->first()
            : User::where('username', $data['username'])
                ->whereHas('role', fn ($query) => $query->whereIn('name', User::rolesForAccountType('admin')))
                ->first();

        if (! $admin || ! Hash::check($data['password'], $admin->password)) {
            return response()->json(['message' => 'Tên đăng nhập hoặc mật khẩu không đúng.'], 401);
        }

        if ((int) $admin->status !== 1) {
            return response()->json(['message' => 'Tài khoản đã bị khóa.'], 403);
        }

        $token = DB::transaction(function () use ($admin): string {
            if ($admin instanceof Admin) {
                $admin->last_login = now();
                $admin->save();
            }

            $role = $admin instanceof User ? $admin->role?->name : $admin->role;
            $abilities = ['admin'];
            if (in_array($role, ['admin', 'editor', 'catalog-admin'], true)) {
                $abilities[] = 'catalog:manage';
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

    public function me(Request $request): AdminResource
    {
        return new AdminResource($request->user());
    }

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
