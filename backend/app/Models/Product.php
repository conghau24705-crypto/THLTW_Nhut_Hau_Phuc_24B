<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    // Laravel ghi deleted_at và tự loại sản phẩm đã xóa mềm khỏi truy vấn thông thường.
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'brand_id',
        'name',
        'sku',
        'description',
        'price',
        'sale_price',
        'stock',
        'image',
        'status',
        'slug',
        'meta_title',
        'meta_description',
        'sort_order',
        'is_featured',
    ];

    // Chuẩn hóa giá, tồn kho, khóa ngoại và trạng thái về kiểu dữ liệu dùng trong API.
    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'brand_id' => 'integer',
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'stock' => 'integer',
            'status' => 'integer',
            'sort_order' => 'integer',
            'is_featured' => 'boolean',
        ];
    }

    // Khai báo quan hệ từ sản phẩm tới danh mục.
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // Khai báo quan hệ từ sản phẩm tới thương hiệu.
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    // Chỉ lấy sản phẩm có trạng thái đang bán.
    public function scopeActive(Builder $query): void
    {
        $query->where('status', 1);
    }
}
