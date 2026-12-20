<?php

use App\Http\Controllers\Api\Admin\AdminAuthController;
use App\Http\Controllers\Api\Admin\AdminBrandController;
use App\Http\Controllers\Api\Admin\AdminProductController;
use App\Http\Controllers\Api\Admin\AdminProfileController;
use App\Http\Controllers\Api\Admin\AdminRegistrationController;
use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\MemberAuthController;
use App\Http\Controllers\Api\MemberProfileController;
use App\Http\Controllers\Api\PasswordOtpController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\UserAuthController;
use App\Http\Middleware\ActiveAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

// Tài khoản User (/api/user)
Route::get('/user', function (Request $request) {
    // Trả thông tin tài khoản từ token và ẩn các trường xác thực.
    return $request->user()->makeHidden(['password', 'remember_token', 'reset_token', 'reset_expires']);
})->middleware('auth:sanctum');

Route::prefix('user')->group(function () {
    // Đăng nhập và cấp token cho User.
    Route::post('/login', [UserAuthController::class, 'login'])
        ->middleware('throttle:5,1,user-login');

    // Token có quyền user:self dùng để xem hồ sơ và đăng xuất.
    Route::middleware(['auth:sanctum', 'user.type:user', CheckAbilities::class.':user:self'])->group(function () {
        Route::get('/me', [UserAuthController::class, 'me']);
        Route::post('/logout', [UserAuthController::class, 'logout']);
    });
});

// Tài khoản thành viên (/api/auth)
Route::prefix('auth')->group(function () {
    // Đăng ký và đăng nhập thành viên.
    Route::post('/register', [MemberAuthController::class, 'register']);
    Route::post('/login', [MemberAuthController::class, 'login'])
        ->middleware('throttle:5,1,member-login');

    Route::middleware(['auth:sanctum', 'user.type:member'])->group(function () {
        // Xem và cập nhật hồ sơ của thành viên đang đăng nhập.
        Route::get('/me', [MemberAuthController::class, 'me']);
        if (class_exists(MemberProfileController::class)) {
            Route::patch('/me', [MemberProfileController::class, 'update']);
        }

        // Gửi OTP qua email và xác minh OTP khi đổi mật khẩu.
        Route::post('/password/otp', [PasswordOtpController::class, 'sendOtp']);
        Route::post('/password/change', [PasswordOtpController::class, 'changePassword']);

        Route::post('/logout', [MemberAuthController::class, 'logout']);
    });
});

// Tài khoản quản trị (/api/admin)
Route::prefix('admin')->group(function () {
    Route::post('/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:5,1,admin-login');

    Route::middleware(['auth:sanctum', 'user.type:admin'])->group(function () {
        // Xem và cập nhật hồ sơ quản trị viên đang đăng nhập.
        Route::get('/me', [AdminAuthController::class, 'me']);
        Route::patch('/me', [AdminProfileController::class, 'update']);

        // Dùng chung luồng OTP với thành viên, xác định tài khoản từ token quản trị.
        Route::post('/password/otp', [PasswordOtpController::class, 'sendOtp']);
        Route::post('/password/change', [PasswordOtpController::class, 'changePassword']);

        Route::post('/logout', [AdminAuthController::class, 'logout']);

        // Quản trị viên đang hoạt động có thể tạo tài khoản quản trị mới.
        Route::post('/register', [AdminRegistrationController::class, 'register'])
            ->middleware(ActiveAccount::class.':admin');
    });
});

// Quản lý User và thành viên (/api/admin), yêu cầu admin hoạt động và quyền users:manage.
Route::middleware([
    'auth:sanctum',
    'user.type:admin',
    ActiveAccount::class.':admin',
    CheckAbilities::class.':users:manage',
])->prefix('admin')->group(function () {
    // Xem danh sách và chi tiết User, tạo, sửa và xóa tài khoản.
    Route::apiResource('users', AdminUserController::class)->whereNumber('user');

    // Xem danh sách và chi tiết thành viên, sửa hồ sơ, khóa hoặc mở khóa.
    Route::apiResource('members', AdminMemberController::class)
        ->only(['index', 'show', 'update'])
        ->where(['member' => '[0-9]+']);
    Route::patch('/members/{member}/status', [AdminMemberController::class, 'updateStatus'])
        ->whereNumber('member');
});

// Các thao tác quản trị danh mục, thương hiệu và sản phẩm dùng chung quyền catalog:manage.
$catalogMiddleware = [
    'auth:sanctum',
    ActiveAccount::class.':admin,editor,catalog-admin',
    CheckAbilities::class.':catalog:manage',
];

// Danh mục (categories)
Route::prefix('categories')->controller(CategoryController::class)->group(function () {
    // Xem công khai danh sách và chi tiết theo ID hoặc slug.
    Route::get('/', 'index');
    Route::get('/id/{id}', 'showById')->whereNumber('id');
    Route::get('/slug/{slug}', 'showBySlug');
});

Route::prefix('admin')->middleware($catalogMiddleware)->group(function () {
    // Thùng rác, khôi phục và xóa vĩnh viễn. Đặt trước route chi tiết theo ID.
    Route::prefix('categories')->controller(AdminCategoryController::class)->group(function () {
        Route::get('trash', 'trash');
        Route::patch('{id}/restore', 'restore')->whereNumber('id');
        Route::delete('{id}/force', 'forceDelete')->whereNumber('id');
    });

    // Danh sách, chi tiết, tạo, sửa và xóa mềm.
    Route::apiResource('categories', AdminCategoryController::class)->whereNumber('category');
});

// Thương hiệu (brands)
Route::prefix('brands')->controller(BrandController::class)->group(function () {
    // Xem công khai danh sách và chi tiết theo ID hoặc slug.
    Route::get('/', 'index');
    Route::get('/id/{id}', 'showById')->whereNumber('id');
    Route::get('/slug/{slug}', 'showBySlug');
});

Route::prefix('admin')->middleware($catalogMiddleware)->group(function () {
    // Thùng rác, khôi phục và xóa vĩnh viễn.
    Route::prefix('brands')->controller(AdminBrandController::class)->group(function () {
        Route::get('trash', 'trash');
        Route::patch('{id}/restore', 'restore')->whereNumber('id');
        Route::delete('{id}/force-delete', 'forceDelete')->whereNumber('id');
    });

    // Danh sách, chi tiết, tạo, sửa và xóa mềm.
    Route::apiResource('brands', AdminBrandController::class)->whereNumber('brand');
});

// Sản phẩm (products)
Route::prefix('products')->controller(ProductController::class)->group(function () {
    // Xem công khai danh sách và chi tiết theo ID hoặc slug.
    Route::get('/', 'index');
    Route::get('/id/{id}', 'showById')->whereNumber('id');
    Route::get('/slug/{slug}', 'showBySlug');
});

Route::middleware($catalogMiddleware)->group(function () {
    // Các URL /api/products dùng để tạo, sửa và xóa mềm vẫn yêu cầu quyền catalog:manage.
    Route::post('/products', [ProductController::class, 'store']);
    Route::match(['put', 'patch'], '/products/{product}', [ProductController::class, 'update'])
        ->whereNumber('product');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])
        ->whereNumber('product');

    Route::prefix('admin')->group(function () {
        // Thùng rác, khôi phục và xóa vĩnh viễn.
        Route::prefix('products')->controller(AdminProductController::class)->group(function () {
            Route::get('trash', 'trash');
            Route::patch('{id}/restore', 'restore')->whereNumber('id');
            Route::delete('{id}/force-delete', 'forceDelete')->whereNumber('id');
        });

        // Danh sách và chi tiết phục vụ quản trị.
        Route::apiResource('products', AdminProductController::class)
            ->only(['index', 'show'])
            ->where(['product' => '[0-9]+']);

        // Tạo, sửa và xóa mềm dưới tiền tố /api/admin/products.
        Route::apiResource('products', ProductController::class)
            ->only(['store', 'update', 'destroy'])
            ->where(['product' => '[0-9]+']);
    });
});

// Hóa đơn: danh sách, chi tiết, trạng thái đơn và thanh toán.
require __DIR__.'/orders.php';
require __DIR__.'/order-details.php';

// Giỏ hàng của người dùng.
require __DIR__.'/cart.php';
