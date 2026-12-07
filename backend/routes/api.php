<?php

use App\Http\Controllers\Api\Admin\AdminProductController;
use App\Http\Middleware\ActiveAccount;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


//Category routes
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/id/{id}', [CategoryController::class, 'showById']);
Route::get('/categories/slug/{slug}', [CategoryController::class, 'showBySlug']);

//Brand routes
Route::get('/brands', [BrandController::class, 'index']);
Route::get('/brands/id/{id}', [BrandController::class, 'showById']);
Route::get('/brands/slug/{slug}', [BrandController::class, 'showBySlug']);

//Product routes
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/id/{id}', [ProductController::class, 'showById']);
Route::get('/products/slug/{slug}', [ProductController::class, 'showBySlug']);

// ----- QUẢN TRỊ -----
Route::prefix('admin')->group(function () {

    // Quản lý danh mục
    Route::prefix('categories')->controller(AdminCategoryController::class)->group(function () {
        Route::get('trash', 'trash');
        Route::patch('{id}/restore', 'restore')->whereNumber('id');
        Route::delete('{id}/force', 'forceDelete')->whereNumber('id');
    });

    Route::apiResource('categories', AdminCategoryController::class);
});


// Các thao tác ghi sản phẩm và API quản trị yêu cầu quyền quản lý danh mục.
Route::middleware(['auth:sanctum', ActiveAccount::class.':admin,editor,catalog-admin', CheckAbilities::class.':catalog:manage'])->group(function () {
    Route::post('/products', [ProductController::class, 'store']);
    Route::match(['put', 'patch'], '/products/{product}', [ProductController::class, 'update'])->whereNumber('product');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->whereNumber('product');

    Route::prefix('admin')->group(function () {
        Route::apiResource('products', AdminProductController::class)
            ->only(['index', 'show'])
            ->where(['product' => '[0-9]+']);
        Route::apiResource('products', ProductController::class)
            ->only(['store', 'update', 'destroy'])
            ->where(['product' => '[0-9]+']);
    });
});
