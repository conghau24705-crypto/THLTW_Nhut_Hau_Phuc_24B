<?php

use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Middleware\ActiveAccount;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

// Người mua xem các đơn của mình và có thể đặt hàng từ giỏ.
Route::middleware(['auth:sanctum', 'user.type:customer', CheckForAnyAbility::class.':member,user:self'])->group(function () {
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
});

// Chỉ quản trị viên đang hoạt động có token quản trị mới xem được mọi hóa đơn.
Route::get('/admin/orders', [OrderController::class, 'adminIndex'])
    ->middleware(['auth:sanctum', 'user.type:admin', ActiveAccount::class.':admin', CheckAbilities::class.':admin']);

Route::get('/admin/dashboard', DashboardController::class)
    ->middleware(['auth:sanctum', 'user.type:admin', ActiveAccount::class.':admin', CheckAbilities::class.':admin']);
