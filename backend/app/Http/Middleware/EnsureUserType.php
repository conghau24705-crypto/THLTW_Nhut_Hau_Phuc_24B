<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Models\Member;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserType
{
    public function handle(Request $request, Closure $next, string $type): Response
    {
        // Đối chiếu model mà Sanctum xác thực với kiểu tài khoản yêu cầu trên route.
        $classes = [
            'admin' => Admin::class,
            'member' => Member::class,
            'user' => User::class,
            'customer' => null,
        ];

        $user = $request->user();
        $class = $classes[$type] ?? null;

        $matches = $type === 'customer' ? $user instanceof Member || $user instanceof User : $class && $user instanceof $class;
        if (! $matches) {
            return response()->json(['message' => 'Bạn không có quyền truy cập chức năng này.'], 403);
        }

        if ((int) $user->status !== 1) {
            return response()->json(['message' => 'Tài khoản đã bị khóa.'], 403);
        }

        return $next($request);
    }
}
