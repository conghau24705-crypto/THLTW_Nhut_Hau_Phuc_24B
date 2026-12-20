<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    // Chuẩn bị thông tin cho một dòng hàng, gồm ID dùng để sửa hoặc xóa, số lượng và dữ liệu sản phẩm.
    // Nếu sản phẩm đã bị xóa mềm, dòng hàng vẫn trả về để người dùng có thể xóa khỏi giỏ.
    public function toArray(Request $request): array
    {
        $product = $this->product;

        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'quantity' => $this->quantity,
            'product' => $product ? [
                'name' => $product->name,
                'price' => $product->price,
                'sale_price' => $product->sale_price,
                'status' => $product->status,
                'stock' => $product->stock,
            ] : null,
        ];
    }
}
