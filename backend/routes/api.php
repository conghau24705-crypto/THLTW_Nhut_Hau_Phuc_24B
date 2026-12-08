<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\AdminBrandController;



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

    // Brands
    Route::get('brands/trash', [AdminBrandController::class, 'trash']);
    Route::patch('brands/{id}/restore', [AdminBrandController::class, 'restore']);
    Route::delete('brands/{id}/force-delete', [AdminBrandController::class, 'forceDelete']);

    Route::apiResource('brands', AdminBrandController::class);

    // Categories giữ nguyên
    Route::apiResource('categories', AdminCategoryController::class);
});
