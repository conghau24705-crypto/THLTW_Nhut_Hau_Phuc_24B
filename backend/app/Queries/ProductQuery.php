<?php

namespace App\Queries;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ProductQuery
{
    // Sắp xếp sản phẩm theo sort_order và lấy 12 bản ghi mỗi trang.
    public function paginate(): LengthAwarePaginator
    {
        return $this->activeProducts()->orderBy('sort_order')->paginate(12);
    }

    // Truy vấn sản phẩm quản trị theo thứ tự hiển thị, gồm cả bản ghi đã tắt.
    public function paginateForAdmin(string $keyword = '', ?int $status = null, int $perPage = 12): LengthAwarePaginator
    {
        return Product::query()
            ->with(['category', 'brand'])
            ->when($keyword !== '', function (Builder $query) use ($keyword): void {
                $query->where(function (Builder $matches) use ($keyword): void {
                    $matches->where('name', 'like', "%{$keyword}%")->orWhere('sku', 'like', "%{$keyword}%");
                });
            })
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->orderBy('sort_order')->orderBy('id')->paginate($perPage)->withQueryString();
    }

    // Lấy các sản phẩm đã xóa mềm, mới xóa hiển thị trước.
    // Lấy sản phẩm trong thùng rác, ưu tiên sản phẩm vừa bị xóa.
    public function paginateTrashedForAdmin(): LengthAwarePaginator
    {
        return Product::onlyTrashed()
            ->with(['category', 'brand'])
            ->orderByDesc('deleted_at')
            ->orderByDesc('id')
            ->paginate(12);
    }

    // Tra sản phẩm đang hoạt động bằng khóa chính.
    public function findById(int $id): Product
    {
        return $this->activeProducts()->findOrFail($id);
    }

    // Tra sản phẩm đang hoạt động bằng slug và báo 404 nếu thiếu.
    public function findBySlug(string $slug): Product
    {
        return $this->activeProducts()->where('slug', $slug)->firstOrFail();
    }

    // Lọc sản phẩm đang bán và nạp sẵn danh mục, thương hiệu để tránh truy vấn lặp.
    /** @return Builder<Product> */
    private function activeProducts(): Builder
    {
        return Product::active()
            ->with(['category', 'brand']);
    }
}
