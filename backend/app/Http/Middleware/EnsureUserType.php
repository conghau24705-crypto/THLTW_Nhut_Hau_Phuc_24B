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
        $classes = [
            'admin' => Admin::class,
            'member' => Member::class,
        ];

        $user = $request->user();
        $class = $classes[$type] ?? null;

        // Token từ bảng users được phân loại bằng role_id trên XAMPP.
        $allowed = $user instanceof User ? $user->hasAccountType($type) : ($class && $user instanceof $class);
        if (! $allowed) {
            return response()->json(['message' => 'Bạn không có quyền truy cập chức năng này.'], 403);
        }

        if ((int) $user->status !== 1) {
            return response()->json(['message' => 'Tài khoản đã bị khóa.'], 403);
        }

        return $next($request);
    }
}