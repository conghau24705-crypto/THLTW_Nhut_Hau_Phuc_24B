<?php

namespace App\Http\Resources;

use App\Models\OrderItem;
use Illuminate\Http\Request;

class OrderDetailResource extends OrderResource
{
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'customer_name' => $this->customer_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'shipping_address' => $this->shipping_address,
            'subtotal' => $this->subtotal === null ? null : (string) $this->subtotal,
            'discount' => $this->discount === null ? null : (string) $this->discount,
            'payment_method' => $this->payment_method,
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
            // Dùng tên và giá đã lưu trên hóa đơn, kể cả khi sản phẩm đã bị xóa.
            'items' => $this->items->map(fn (OrderItem $item): array => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'quantity' => $item->quantity,
                'price' => $item->price,
            ]),
        ];
    }
}
