<?php

use App\Http\Controllers\Api\OrderController;
use App\Http\Middleware\ActiveAccount;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

// User chỉ xem hóa đơn của chính mình bằng token user:self.
Route::get('/orders', [OrderController::class, 'index'])
    ->middleware(['auth:sanctum', 'user.type:user', CheckAbilities::class.':user:self']);

// Chỉ quản trị viên đang hoạt động có token quản trị mới xem được mọi hóa đơn.
Route::get('/admin/orders', [OrderController::class, 'adminIndex'])
    ->middleware(['auth:sanctum', 'user.type:admin', ActiveAccount::class.':admin', CheckAbilities::class.':admin']);
