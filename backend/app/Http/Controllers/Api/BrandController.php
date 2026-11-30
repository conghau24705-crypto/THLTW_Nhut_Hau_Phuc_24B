<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BrandController extends Controller
{
    // GET /api/brands
    // Lấy tất cả thương hiệu có phân trang
    public function index(): AnonymousResourceCollection
    {
        $brands = Brand::active()
            ->orderBy('sort_order')
            ->paginate(12);

        return BrandResource::collection($brands);
    }

    // GET /api/brands/id/{id}
    // Lấy thương hiệu theo ID
    public function showById(int $id): BrandResource
    {
        $brand = Brand::active()->findOrFail($id);

        return new BrandResource($brand);
    }

    // GET /api/brands/slug/{slug}
    // Lấy thương hiệu theo slug
    public function showBySlug(string $slug): BrandResource
    {
        $brand = Brand::active()
            ->where('slug', $slug)
            ->firstOrFail();

        return new BrandResource($brand);
    }
}