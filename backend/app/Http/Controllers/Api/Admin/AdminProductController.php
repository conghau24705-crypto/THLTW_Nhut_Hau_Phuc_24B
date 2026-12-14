<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminProductResource;
use App\Models\Product;
use App\Queries\ProductQuery;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class AdminProductController extends Controller
{
    // Nhận lớp truy vấn sản phẩm dùng cho API quản trị.
    public function __construct(private readonly ProductQuery $query) {}

    // Lấy danh sách phân trang gồm cả sản phẩm đang bán và sản phẩm đã tắt.
    public function index(): AnonymousResourceCollection
    {
        return AdminProductResource::collection($this->query->paginateForAdmin());
    }

    // Trả đầy đủ thông tin của sản phẩm để quản trị kiểm tra và chỉnh sửa.
    public function show(Product $product): AdminProductResource
    {
        return new AdminProductResource($product->load(['category', 'brand']));
    }

    // Thùng rác chỉ lấy sản phẩm đã xóa mềm và trả kết quả theo từng trang.
    public function trash(): AnonymousResourceCollection
    {
        return AdminProductResource::collection($this->query->paginateTrashedForAdmin());
    }

    // Khóa sản phẩm trong thùng rác trong lúc khôi phục để xử lý các yêu cầu đồng thời.
    public function restore(int $id): AdminProductResource
    {
        return DB::transaction(function () use ($id): AdminProductResource {
            $product = Product::onlyTrashed()->lockForUpdate()->findOrFail($id);
            $product->restore();

            return new AdminProductResource($product->load(['category', 'brand']));
        });
    }
}
