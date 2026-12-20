<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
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
