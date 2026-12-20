<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    // Chuẩn bị JSON cho màn hình giỏ hàng. Tài khoản chưa từng tạo giỏ nhận id: null và items: [].
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource?->id,
            'items' => CartItemResource::collection($this->resource?->items ?? collect()),
        ];
    }
}
