<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['product_id', 'quantity'];

    protected $casts = ['quantity' => 'integer'];

    // Dùng cart_id để tìm giỏ đang chứa dòng hàng.
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    // Dùng product_id để tìm sản phẩm. Laravel sẽ bỏ qua sản phẩm đã xóa mềm.
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
