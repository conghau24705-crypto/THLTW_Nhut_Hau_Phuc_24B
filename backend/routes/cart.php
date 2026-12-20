<?php

use App\Http\Controllers\Api\CartController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

Route::prefix('cart')
    ->middleware(['auth:sanctum', 'user.type:user', CheckAbilities::class.':user:self'])
    ->controller(CartController::class)
    ->group(function (): void {
        Route::get('/', 'show');
        Route::post('/items', 'store');
        Route::patch('/items/{item}', 'update')->whereNumber('item');
        Route::delete('/items/{item}', 'destroy')->whereNumber('item');
        Route::delete('/', 'clear');
    });
