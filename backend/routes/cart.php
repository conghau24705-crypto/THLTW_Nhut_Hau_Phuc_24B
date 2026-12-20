<?php

use App\Http\Controllers\Api\CartController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

// Tất cả đường dẫn bên dưới thuộc /api/cart và yêu cầu token đăng nhập của người mua.
Route::prefix('cart')
    ->middleware(['auth:sanctum', 'user.type:customer', CheckForAnyAbility::class.':member,user:self'])
    ->controller(CartController::class)
    ->group(function (): void {
        // Xem giỏ của User đang đăng nhập.
        Route::get('/', 'show');
        // Thêm sản phẩm hoặc cộng số lượng vào dòng đang có.
        Route::post('/items', 'store');
        // Sửa số lượng theo ID dòng hàng trong giỏ.
        Route::patch('/items/{item}', 'update')->whereNumber('item');
        // Xóa một dòng trong giỏ.
        Route::delete('/items/{item}', 'destroy')->whereNumber('item');
        // Xóa tất cả các dòng trong giỏ hiện tại.
        Route::delete('/', 'clear');
    });
