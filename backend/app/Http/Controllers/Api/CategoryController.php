<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    // GET /api/categories
    // Lấy tất cả danh mục có phân trang
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::active()
            ->with(['children' => fn ($query) => $query->active()])
            ->orderBy('sort_order')
            ->paginate(12);

        return CategoryResource::collection($categories);
    }

    // GET /api/categories/id/{id}
    // Lấy danh mục theo ID
    public function showById(int $id): CategoryResource
    {
        $category = Category::active()
            ->with(['children' => fn ($query) => $query->active()])
            ->findOrFail($id);

        return new CategoryResource($category);
    }

    // GET /api/categories/slug/{slug}
    // Lấy danh mục theo slug
    public function showBySlug(string $slug): CategoryResource
    {
        $category = Category::active()
            ->with(['children' => fn ($query) => $query->active()])
            ->where('slug', $slug)
            ->firstOrFail();

        return new CategoryResource($category);
    }
}