<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BrandRequest;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;


class AdminBrandController extends Controller
{
    // GET /api/admin/brands?page=&per_page=&keyword=&status=&all=
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Brand::query()
            ->when($request->filled('keyword'), fn ($q) =>
                $q->where('name', 'like', '%' . $request->input('keyword') . '%'))
            ->when($request->filled('status'), fn ($q) =>
                $q->where('status', $request->integer('status')))
            ->orderBy('sort_order')
            ->orderByDesc('id');

        // ?all=1 -> trả về toàn bộ thương hiệu
        if ($request->boolean('all')) {
            return BrandResource::collection($query->get());
        }

        // Giới hạn per_page từ 1 đến 50
        $perPage = max(1, min($request->integer('per_page', 10), 50));

        $brands = $query->paginate($perPage)->withQueryString();

        return BrandResource::collection($brands);
    }

    // GET /api/admin/brands/{brand}
    public function show(Brand $brand): BrandResource
    {
        return new BrandResource($brand);
    }

    // POST /api/admin/brands
    public function store(BrandRequest $request): JsonResponse
    {
        $brand = Brand::create($request->validated());

        return (new BrandResource($brand->refresh()))
            ->additional(['message' => 'Thêm thương hiệu thành công.'])
            ->response()
            ->setStatusCode(201);
    }

    // PUT /api/admin/brands/{brand}
    public function update(BrandRequest $request, Brand $brand): BrandResource
    {
        $brand->update($request->validated());

        return (new BrandResource($brand->refresh()))
            ->additional(['message' => 'Cập nhật thương hiệu thành công.']);
    }

    // DELETE /api/admin/brands/{brand}
    public function destroy(Brand $brand): JsonResponse
    {
        // Không xóa thương hiệu đang có sản phẩm
        if (DB::table('products')->where('brand_id', $brand->id)->exists()) {
            return response()->json([
                'message' => 'Không thể xóa: thương hiệu đang có sản phẩm.'
            ], 422);
        }

        $brand->delete();

        return response()->json([
            'message' => 'Đã xóa thương hiệu.'
        ]);
    }
    // GET /api/admin/brands/trash
// Lấy danh sách thương hiệu đã xóa mềm
public function trash(): AnonymousResourceCollection
{
    $brands = Brand::onlyTrashed()
        ->orderByDesc('deleted_at')
        ->paginate(10);

    return BrandResource::collection($brands);
}


// PATCH /api/admin/brands/{id}/restore
// Khôi phục thương hiệu
public function restore(int $id): JsonResponse
{
    $brand = Brand::onlyTrashed()->findOrFail($id);

    $brand->restore();

    return response()->json([
        'message' => 'Khôi phục thương hiệu thành công.',
        'data' => new BrandResource($brand),
    ]);
}


// DELETE /api/admin/brands/{id}/force-delete
// Xóa vĩnh viễn thương hiệu
public function forceDelete(int $id): JsonResponse
{
    $brand = Brand::onlyTrashed()->findOrFail($id);

    $brand->forceDelete();

    return response()->json([
        'message' => 'Xóa vĩnh viễn thương hiệu thành công.',
    ]);
}
}
