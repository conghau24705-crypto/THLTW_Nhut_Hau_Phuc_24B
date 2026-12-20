<?php

use App\Http\Controllers\Api\OrderDetailController;
use App\Http\Middleware\ActiveAccount;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

// Người mua chỉ xem và hủy hóa đơn của chính mình.
Route::prefix('orders')->middleware([
    'auth:sanctum',
    'user.type:customer',
    CheckForAnyAbility::class.':member,user:self',
])->controller(OrderDetailController::class)->group(function () {
    Route::get('{order}', 'show')->whereNumber('order');
    Route::patch('{order}/cancel', 'cancel')->whereNumber('order');
});

// Quản trị viên đang hoạt động có quyền xem và cập nhật đơn hàng.
Route::prefix('admin/orders')->middleware([
    'auth:sanctum',
    'user.type:admin',
    ActiveAccount::class.':admin',
    CheckAbilities::class.':admin',
])->controller(OrderDetailController::class)->group(function () {
    Route::get('{order}', 'showForAdmin')->whereNumber('order');
    Route::patch('{order}/status', 'updateStatus')->whereNumber('order');
    Route::patch('{order}/payment-status', 'updatePaymentStatus')->whereNumber('order');
});
