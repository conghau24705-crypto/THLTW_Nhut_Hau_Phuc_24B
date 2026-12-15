<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ActiveAccount
{
    // Chặn tài khoản bị khóa hoặc không có vai trò mà route yêu cầu.
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $account = $request->user();
        abort_unless($account && (int) $account->status === 1, 403, 'Tài khoản đã bị khóa.');

        // Main dùng model Admin riêng. Bản chạy XAMPP cũng hỗ trợ vai trò từ bảng users.
        $role = match (true) {
            $account instanceof Admin => $account->role,
            $account instanceof User => $account->role?->name,
            default => null,
        };
        if ($roles) {
            abort_unless(in_array($role, $roles, true), 403, 'Tài khoản không có quyền thực hiện thao tác này.');
        }

        return $next($request);
    }
}
