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
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    // GET /api/admin/categories
    // Danh sách danh mục
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Category::with('parent')
            ->when($request->filled('keyword'), fn ($q) =>
                $q->where('name', 'like', '%' . $request->input('keyword') . '%'))
            ->when($request->filled('status'), fn ($q) =>
                $q->where('status', $request->integer('status')))
            ->orderBy('sort_order')
            ->orderByDesc('id');

        // Lấy toàn bộ danh mục
        if ($request->boolean('all')) {
            return CategoryResource::collection($query->get());
        }

        // Phân trang từ 1 đến 50 bản ghi
        $perPage = max(1, min($request->integer('per_page', 10), 50));

        $categories = $query->paginate($perPage)->withQueryString();

        return CategoryResource::collection($categories);
    }

    // GET /api/admin/categories/{category}
    // Chi tiết danh mục
    public function show(Category $category): CategoryResource
    {
        $category->load([
            'parent',
            'children' => fn ($q) => $q->orderBy('sort_order')
        ]);

        return new CategoryResource($category);
    }

    // POST /api/admin/categories
    // Thêm danh mục
    public function store(CategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        return (new CategoryResource($category->refresh()))
            ->additional([
                'message' => 'Thêm danh mục thành công.'
            ])
            ->response()
            ->setStatusCode(201);
    }

    // PUT/PATCH /api/admin/categories/{category}
    // Cập nhật danh mục
    public function update(
        CategoryRequest $request,
        Category $category
    ): CategoryResource
    {
        $data = $request->validated();

        // Kiểm tra cây danh mục và lưu cha mới trong cùng giao dịch.
        return DB::transaction(function () use ($category, $data): CategoryResource {
            $category = Category::query()->lockForUpdate()->findOrFail($category->getKey());

            if (isset($data['parent_id'])) {
                $this->ensureParentDoesNotCreateCycle($category, (int) $data['parent_id']);
            }

            $category->update($data);

            return (new CategoryResource($category->load('parent')))
                ->additional([
                    'message' => 'Cập nhật danh mục thành công.'
                ]);
        }, 3);
    }

    private function ensureParentDoesNotCreateCycle(Category $category, int $parentId): void
    {
        $parent = Category::query()->lockForUpdate()->find($parentId);

        if ($parent === null) {
            throw ValidationException::withMessages([
                'parent_id' => 'Danh mục cha không tồn tại hoặc đã bị xóa mềm.',
            ]);
        }

        // Duyệt ngược qua cả các tổ tiên đã xóa mềm để phát hiện vòng lặp.
        $visited = [$category->getKey() => true];

        while ($parent !== null) {
            if (isset($visited[$parent->getKey()])) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Không thể chọn danh mục con, danh mục cháu hoặc danh mục thuộc nhánh có vòng lặp làm danh mục cha.',
                ]);
            }

            $visited[$parent->getKey()] = true;
            $parent = $parent->parent_id === null
                ? null
                : Category::withTrashed()->lockForUpdate()->find($parent->parent_id);
        }
    }

    // DELETE /api/admin/categories/{category}
    // Xóa mềm danh mục
    public function destroy(Category $category): JsonResponse
    {
        // Không xóa danh mục còn danh mục con hoạt động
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

        // Chuyển danh mục vào thùng rác
        $category->delete();

        return response()->json([
            'message' => 'Đã chuyển danh mục vào thùng rác.'
        ]);
    }

    // GET /api/admin/categories/trash
    // Danh sách danh mục trong thùng rác
    public function trash(Request $request): AnonymousResourceCollection
    {
        // Chỉ lấy danh mục đã bị xóa mềm
        $query = Category::onlyTrashed()

            // Lấy cả danh mục cha đã bị xóa mềm
            ->with([
                'parent' => fn ($q) => $q->withTrashed()
            ])

            // Tìm kiếm theo tên hoặc slug
            ->when($request->filled('keyword'), function ($q) use ($request) {
                $keyword = trim($request->input('keyword'));

                $q->where(function ($subQuery) use ($keyword) {
                    $subQuery
                        ->where('name', 'like', '%' . $keyword . '%')
                        ->orWhere('slug', 'like', '%' . $keyword . '%');
                });
            })

            // Lọc theo trạng thái
            ->when($request->filled('status'), fn ($q) =>
                $q->where('status', $request->integer('status')))

            // Danh mục mới xóa hiển thị trước
            ->orderByDesc('deleted_at')
            ->orderByDesc('id');

        // Lấy toàn bộ danh mục trong thùng rác
        if ($request->boolean('all')) {
            return CategoryResource::collection($query->get());
        }

        // Phân trang từ 1 đến 50 bản ghi
        $perPage = max(1, min($request->integer('per_page', 10), 50));

        $categories = $query
            ->paginate($perPage)
            ->withQueryString();

        return CategoryResource::collection($categories);
    }

    // PATCH /api/admin/categories/{id}/restore
    // Khôi phục danh mục
    public function restore(int $id): JsonResponse
    {
        // Chỉ tìm danh mục trong thùng rác
        $category = Category::onlyTrashed()->findOrFail($id);

        // Kiểm tra danh mục cha còn tồn tại và chưa bị xóa mềm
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
            'data' => new CategoryResource(
                $category->load('parent')
            )
        ]);
    }

    // DELETE /api/admin/categories/{id}/force
    // Xóa vĩnh viễn danh mục
    public function forceDelete(int $id): JsonResponse
    {
        // Chỉ cho phép xóa vĩnh viễn từ thùng rác
        $category = Category::onlyTrashed()->findOrFail($id);

        // Kiểm tra cả danh mục con đã bị xóa mềm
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
