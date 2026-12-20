<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'member_id'];

    // Dùng user_id của giỏ để tìm tài khoản sở hữu giỏ này.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Tìm tất cả dòng hàng có cart_id trỏ về giỏ này.
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }
}
