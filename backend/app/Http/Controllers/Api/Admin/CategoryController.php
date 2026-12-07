<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class CategoryController extends Controller
{
    // GET /api/admin/categories?page=&per_page=&keyword=&status=&all=
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Category::with('parent')
            ->when($request->filled('keyword'), fn ($q) =>
                $q->where('name', 'like', '%' . $request->input('keyword') . '%'))
            ->when($request->filled('status'), fn ($q) =>
                $q->where('status', $request->integer('status')))
            ->orderBy('sort_order')
            ->orderByDesc('id');

        // ?all=1 -> trả toàn bộ (dùng cho ô chọn danh mục cha)
        if ($request->boolean('all')) {
            return CategoryResource::collection($query->get());
        }

        // Giới hạn per_page trong khoảng 1..50
        $perPage = max(1, min($request->integer('per_page', 10), 50));

        $categories = $query->paginate($perPage)->withQueryString();

        return CategoryResource::collection($categories);
    }

    // GET /api/admin/categories/{category}
    public function show(Category $category): CategoryResource
    {
        $category->load([
            'parent',
            'children' => fn ($q) => $q->orderBy('sort_order')
        ]);

        return new CategoryResource($category);
    }

    // POST /api/admin/categories
    public function store(CategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        return (new CategoryResource($category->refresh()))
            ->additional(['message' => 'Thêm danh mục thành công.'])
            ->response()
            ->setStatusCode(201);
    }

    // PUT /api/admin/categories/{category}
    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        $category->update($request->validated());

        return (new CategoryResource($category->load('parent')))
            ->additional(['message' => 'Cập nhật danh mục thành công.']);
    }

    // DELETE /api/admin/categories/{category}
    // Xóa mềm danh mục
    public function destroy(Category $category): JsonResponse
    {
        // Không xóa danh mục còn danh mục con
        if ($category->children()->exists()) {
            return response()->json([
                'message' => 'Không thể xóa: danh mục đang có danh mục con.'
            ], 422);
        }

        // Không xóa danh mục còn sản phẩm
        if (DB::table('products')
            ->where('category_id', $category->id)
            ->exists()) {

            return response()->json([
                'message' => 'Không thể xóa: danh mục đang chứa sản phẩm.'
            ], 422);
        }

        // Xóa mềm, dữ liệu vẫn còn trong CSDL
        $category->delete();

        return response()->json([
            'message' => 'Đã chuyển danh mục vào thùng rác.'
        ]);
    }

    // GET /api/admin/categories/trash
    // Danh sách danh mục đã xóa mềm
    public function trash(Request $request): AnonymousResourceCollection
    {
        $query = Category::onlyTrashed()
            ->with('parent')
            ->when($request->filled('keyword'), fn ($q) =>
                $q->where('name', 'like', '%' . $request->input('keyword') . '%'))
            ->when($request->filled('status'), fn ($q) =>
                $q->where('status', $request->integer('status')))
            ->orderByDesc('deleted_at')
            ->orderByDesc('id');

        // Trả toàn bộ danh mục trong thùng rác
        if ($request->boolean('all')) {
            return CategoryResource::collection($query->get());
        }

        // Phân trang danh mục đã xóa
        $perPage = max(1, min($request->integer('per_page', 10), 50));

        $categories = $query->paginate($perPage)->withQueryString();

        return CategoryResource::collection($categories);
    }

    // PATCH /api/admin/categories/{id}/restore
    // Khôi phục danh mục đã xóa mềm
    public function restore(int $id): JsonResponse
    {
        // Chỉ tìm danh mục đã xóa mềm
        $category = Category::onlyTrashed()->findOrFail($id);

        // Kiểm tra danh mục cha
        if ($category->parent_id !== null &&
            !Category::whereKey($category->parent_id)->exists()) {

            return response()->json([
                'message' => 'Không thể khôi phục: vui lòng khôi phục danh mục cha trước.'
            ], 422);
        }

        // Khôi phục danh mục
        $category->restore();

        return response()->json([
            'message' => 'Khôi phục danh mục thành công.',
            'data' => new CategoryResource($category->load('parent'))
        ]);
    }

    // DELETE /api/admin/categories/{id}/force-delete
    // Xóa vĩnh viễn danh mục khỏi CSDL
    public function forceDelete(int $id): JsonResponse
    {
        // Chỉ cho phép xóa vĩnh viễn danh mục đã xóa mềm
        $category = Category::onlyTrashed()->findOrFail($id);

        // Kiểm tra cả danh mục con đã xóa mềm
        if ($category->children()->withTrashed()->exists()) {
            return response()->json([
                'message' => 'Không thể xóa vĩnh viễn: danh mục đang có danh mục con.'
            ], 422);
        }

        // Kiểm tra sản phẩm thuộc danh mục
        if (DB::table('products')
            ->where('category_id', $category->id)
            ->exists()) {

            return response()->json([
                'message' => 'Không thể xóa vĩnh viễn: danh mục đang chứa sản phẩm.'
            ], 422);
        }

        // Xóa hoàn toàn bản ghi khỏi CSDL
        $category->forceDelete();

        return response()->json([
            'message' => 'Đã xóa vĩnh viễn danh mục.'
        ]);
    }
}
