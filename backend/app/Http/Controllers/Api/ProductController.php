<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Queries\ProductQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ProductController extends Controller
{
    // Nhận lớp truy vấn sản phẩm để controller chỉ điều phối dữ liệu và phản hồi HTTP.
    public function __construct(private readonly ProductQuery $query) {}

    // Trả danh sách sản phẩm công khai đang hoạt động, có phân trang.
    public function index(): AnonymousResourceCollection
    {
        return ProductResource::collection($this->query->paginate());
    }

    // Tìm sản phẩm đang hoạt động theo ID. Trả 404 nếu không tìm thấy.
    public function showById(int $id): ProductResource
    {
        return new ProductResource($this->query->findById($id));
    }

    // Tìm sản phẩm đang hoạt động theo slug trong URL.
    public function showBySlug(string $slug): ProductResource
    {
        return new ProductResource($this->query->findBySlug($slug));
    }

    // Tạo sản phẩm từ dữ liệu đã kiểm tra và trả HTTP 201.
    public function store(ProductRequest $request): JsonResponse
    {
        $product = Product::query()->create($request->validated())->refresh()->load(['category', 'brand']);

        return (new ProductResource($product))->response()->setStatusCode(201);
    }

    // Lưu các trường hợp lệ vào sản phẩm mà Laravel đã tìm từ URL.
    public function update(ProductRequest $request, Product $product): ProductResource
    {
        $product->update($request->validated());
        $product->refresh()->load(['category', 'brand']);

        return new ProductResource($product);
    }

    // Xóa sản phẩm đã được tìm từ URL và trả HTTP 204 khi thành công.
    public function destroy(Product $product): Response
    {
        $product->delete();

        return response()->noContent();
    }
}
