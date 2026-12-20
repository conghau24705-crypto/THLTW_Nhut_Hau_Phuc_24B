<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    // Các trường được dùng khi tạo đơn; User ID luôn lấy từ token đã xác thực.
    protected $fillable = [
        'user_id',
        'total',
        'status',
        'payment_status',
    ];

    // Chuẩn hóa kiểu dữ liệu trả về cho mã đơn, tiền và trạng thái.
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'member_id' => 'integer',
            'stock_reserved' => 'boolean',
            'total' => 'decimal:2',
            'status' => 'integer',
            'payment_status' => 'integer',
        ];
    }

    // Lấy tài khoản User sở hữu hóa đơn.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Cung cấp danh sách dòng hàng cho phần Order Detail của Hậu.
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
