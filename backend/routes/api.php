<?php

use App\Http\Controllers\Api\MemberAuthController;
use App\Http\Controllers\Api\MemberProfileController;
use App\Http\Controllers\Api\PasswordOtpController;
use App\Http\Controllers\Api\UserAuthController;
use App\Http\Middleware\ActiveAccount;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\Admin\AdminAuthController;
use App\Http\Controllers\Api\Admin\AdminProfileController;
use App\Http\Controllers\Api\Admin\AdminRegistrationController;
use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\AdminProductController;
use App\Http\Controllers\Api\Admin\AdminBrandController;
use App\Http\Controllers\Api\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserController;

// API người dùng
Route::get('/user', function (Request $request) {
    return $request->user()->makeHidden(['password', 'remember_token', 'reset_token', 'reset_expires']);
})->middleware('auth:sanctum');

// API tài khoản User dùng token user:self để xem hồ sơ và đăng xuất.
Route::prefix('user')->group(function () {
    Route::post('/login', [UserAuthController::class, 'login'])
        ->middleware('throttle:5,1,user-login');

    Route::middleware(['auth:sanctum', 'user.type:user', CheckAbilities::class.':user:self'])->group(function () {
        Route::get('/me', [UserAuthController::class, 'me']);
        Route::post('/logout', [UserAuthController::class, 'logout']);
    });
});

// Quản lý tài khoản yêu cầu vai trò admin đang hoạt động và quyền users:manage.
Route::middleware([
    'auth:sanctum',
    'user.type:admin',
    ActiveAccount::class.':admin',
    CheckAbilities::class.':users:manage',
])->prefix('admin')->group(function () {
    Route::apiResource('users', AdminUserController::class)->whereNumber('user');
    Route::apiResource('members', AdminMemberController::class)
        ->only(['index', 'show', 'update'])
        ->where(['member' => '[0-9]+']);
    Route::patch('/members/{member}/status', [AdminMemberController::class, 'updateStatus'])
        ->whereNumber('member');
});

// ----- DANH MỤC -----
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/id/{id}', [CategoryController::class, 'showById'])->whereNumber('id');
Route::get('/categories/slug/{slug}', [CategoryController::class, 'showBySlug']);

// ----- THƯƠNG HIỆU -----
Route::get('/brands', [BrandController::class, 'index']);
Route::get('/brands/id/{id}', [BrandController::class, 'showById'])->whereNumber('id');
Route::get('/brands/slug/{slug}', [BrandController::class, 'showBySlug']);

// ----- SẢN PHẨM -----
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/id/{id}', [ProductController::class, 'showById'])->whereNumber('id');
Route::get('/products/slug/{slug}', [ProductController::class, 'showBySlug']);


// ----- XÁC THỰC THÀNH VIÊN -----
Route::prefix('auth')->group(function () {
    Route::post('/register', [MemberAuthController::class, 'register']);
    Route::post('/login', [MemberAuthController::class, 'login'])
        ->middleware('throttle:5,1,member-login');

    Route::middleware(['auth:sanctum', 'user.type:member'])->group(function () {
        Route::get('/me', [MemberAuthController::class, 'me']);
        Route::post('/logout', [MemberAuthController::class, 'logout']);
        Route::post('/password/otp', [PasswordOtpController::class, 'sendOtp']);
        Route::post('/password/change', [PasswordOtpController::class, 'changePassword']);

        // Bật route sửa hồ sơ thành viên khi controller của Phúc đã được ghép.
        if (class_exists(MemberProfileController::class)) {
            Route::patch('/me', [MemberProfileController::class, 'update']);
        }
    });
});

// ----- XÁC THỰC QUẢN TRỊ -----
Route::prefix('admin')->group(function () {
    Route::post('/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:5,1,admin-login');

    Route::middleware(['auth:sanctum', 'user.type:admin'])->group(function () {
        Route::get('/me', [AdminAuthController::class, 'me']);
        Route::patch('/me', [AdminProfileController::class, 'update']);
        Route::post('/logout', [AdminAuthController::class, 'logout']);
        // Dùng chung luồng OTP với thành viên, lấy tài khoản Admin từ token hiện tại.
        Route::post('/password/otp', [PasswordOtpController::class, 'sendOtp']);
        Route::post('/password/change', [PasswordOtpController::class, 'changePassword']);

        Route::post('/register', [AdminRegistrationController::class, 'register'])
            ->middleware(ActiveAccount::class.':admin');
    });
});

// ----- QUẢN TRỊ DANH MỤC -----
Route::middleware([
    'auth:sanctum',
    ActiveAccount::class.':admin,editor,catalog-admin',
    CheckAbilities::class.':catalog:manage'
])->prefix('admin')->group(function () {

    // Quản lý thùng rác danh mục
    Route::prefix('categories')
        ->controller(AdminCategoryController::class)
        ->group(function () {

            // Khai báo route thùng rác trước apiResource để 'trash' được nhận đúng.
            // Danh sách danh mục đã xóa mềm
            Route::get('trash', 'trash');

            // Khôi phục danh mục
            Route::patch('{id}/restore', 'restore')
                ->whereNumber('id');

            // Xóa vĩnh viễn danh mục
            Route::delete('{id}/force', 'forceDelete')
                ->whereNumber('id');
        });

    // CRUD danh mục
    Route::apiResource('categories', AdminCategoryController::class)->whereNumber('category');
});

// ----- QUẢN TRỊ SẢN PHẨM -----
Route::middleware([
    'auth:sanctum',
    ActiveAccount::class.':admin,editor,catalog-admin',
    CheckAbilities::class.':catalog:manage'
])->group(function () {

    Route::post('/products', [ProductController::class, 'store']);

    Route::match(['put', 'patch'], '/products/{product}', [ProductController::class, 'update'])
        ->whereNumber('product');

    Route::delete('/products/{product}', [ProductController::class, 'destroy'])
        ->whereNumber('product');

    Route::prefix('admin')->group(function () {

        Route::get('/products/trash', [AdminProductController::class, 'trash']);
        Route::patch('/products/{id}/restore', [AdminProductController::class, 'restore'])
            ->whereNumber('id');
        Route::delete('/products/{id}/force-delete', [AdminProductController::class, 'forceDelete'])
            ->whereNumber('id');

        Route::apiResource('products', AdminProductController::class)
            ->only(['index', 'show'])
            ->where(['product' => '[0-9]+']);

        Route::apiResource('products', ProductController::class)
            ->only(['store', 'update', 'destroy'])
            ->where(['product' => '[0-9]+']);
    });

    // ----- QUẢN TRỊ THƯƠNG HIỆU (ADMIN) -----
    Route::middleware([
        'auth:sanctum',
        ActiveAccount::class.':admin,editor,catalog-admin',
        CheckAbilities::class.':catalog:manage'
    ])->prefix('admin')->group(function () {
    
        // Quản lý thùng rác thương hiệu
        Route::prefix('brands')
            ->controller(AdminBrandController::class)
            ->group(function () {
    
                // Danh sách thương hiệu đã xóa mềm
                Route::get('trash', 'trash');
    
                // Khôi phục thương hiệu
                Route::patch('{id}/restore', 'restore')
                    ->whereNumber('id');
    
                // Xóa vĩnh viễn thương hiệu
                Route::delete('{id}/force-delete', 'forceDelete')
                    ->whereNumber('id');
            });
    
        // CRUD thương hiệu
        Route::apiResource('brands', AdminBrandController::class)
            ->whereNumber('brand');
    });
});
