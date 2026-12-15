<?php

use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Route dùng user.type để phân biệt các model Admin, Member và User sau xác thực.
        $middleware->alias([
            'user.type' => \App\Http\Middleware\EnsureUserType::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
       // Mọi lỗi của route api/* (401, 403, 404, 422, 500) đều trả JSON
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Ánh xạ lỗi phụ thuộc dữ liệu sang HTTP 409 cho các thao tác ghi API.
        $exceptions->render(function (QueryException $exception, Request $request) {
            $sqlState = $exception->errorInfo[0] ?? null;
            $driverCode = (int) ($exception->errorInfo[1] ?? 0);
            $driverMessage = $exception->errorInfo[2] ?? '';

            // Laravel 12 đưa lỗi khóa ngoại MariaDB và SQLite vào QueryException.
            $foreignKey = $sqlState === '23503' || ($sqlState === '23000'
                && (in_array($driverCode, [1451, 1452], true)
                    || ($driverCode === 19 && str_contains($driverMessage, 'FOREIGN KEY constraint failed'))));

            if ($foreignKey && $request->is('api/*') && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                return response()->json(['message' => 'Dữ liệu đang được sử dụng hoặc có liên kết không hợp lệ.'], 409);
            }
        });

        // Trả HTTP 409 nếu dữ liệu duy nhất vẫn bị trùng khi ghi vào database.
        $exceptions->render(function (UniqueConstraintViolationException $exception, Request $request) {
            if ($request->is('api/*') && in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
                return response()->json(['message' => 'A record with the same unique value already exists.'], 409);
            }
        });
    })->create();
