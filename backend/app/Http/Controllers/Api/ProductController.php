<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    // Lấy tất cả sản phẩm có phân trang
    public function index(): AnonymousResourceCollection
    {
        $products = Product::active()
            ->with(['category', 'brand'])
            ->orderBy('sort_order')
            ->paginate(12);

        return ProductResource::collection($products);
    }

    // Lấy sản phẩm theo ID
    public function showById(int $id): ProductResource
    {
        $product = Product::active()
            ->with(['category', 'brand'])
            ->findOrFail($id);

        return new ProductResource($product);
    }

    // Lấy sản phẩm theo slug
    public function showBySlug(string $slug): ProductResource
    {
        $product = Product::active()
            ->with(['category', 'brand'])
            ->where('slug', $slug)
            ->firstOrFail();

        return new ProductResource($product);
    }
}
