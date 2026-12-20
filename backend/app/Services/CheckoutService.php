<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CustomerAccount;
use App\Models\Member;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    private const MAX_TOTAL_CENTS = 999999999999;

    public function place(User|Member $account, array $delivery): Order
    {
        return DB::transaction(function () use ($account, $delivery): Order {
            CustomerAccount::lock($account);
            $owner = CustomerAccount::owner($account);
            $cart = Cart::where($owner)->first();
            $items = $cart?->items()->orderBy('product_id')->get();
            if ($items === null || $items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Giỏ hàng đang trống.']);
            }

            $products = Product::active()->whereKey($items->pluck('product_id')->all())
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $subtotal = 0;
            $lines = [];

            foreach ($items as $item) {
                $product = $products->get($item->product_id);
                if ($product === null || $item->quantity < 1 || $item->quantity > $product->stock) {
                    throw ValidationException::withMessages(['cart' => 'Giỏ có sản phẩm ngừng bán hoặc không đủ tồn kho.']);
                }

                $price = $product->sale_price ?? $product->price;
                $priceCents = (int) str_replace('.', '', $price);
                if ($priceCents < 0 || ($priceCents > 0 && $item->quantity > intdiv(self::MAX_TOTAL_CENTS - $subtotal, $priceCents))) {
                    throw ValidationException::withMessages(['cart' => 'Giá hoặc tổng tiền của đơn hàng không hợp lệ.']);
                }

                $subtotal += $priceCents * $item->quantity;
                $lines[] = [
                    'product_id' => $product->getKey(),
                    'product_name' => $product->name,
                    'quantity' => $item->quantity,
                    'price' => $price,
                ];
                $product->decrement('stock', $item->quantity);
            }

            $total = sprintf('%d.%02d', intdiv($subtotal, 100), $subtotal % 100);
            $order = new Order;
            $order->forceFill($owner + $delivery + [
                'email' => $account->email,
                'subtotal' => $total,
                'discount' => '0.00',
                'total' => $total,
                'payment_method' => 'cod',
                'payment_status' => 0,
                'status' => OrderStatus::Pending->value,
                'stock_reserved' => true,
            ])->save();

            foreach ($lines as $line) {
                $order->items()->make()->forceFill($line)->save();
            }
            DB::table('order_status_histories')->insert([
                'order_id' => $order->getKey(),
                'status' => OrderStatus::Pending->value,
                'created_at' => now(),
            ]);
            $cart->items()->delete();

            return $order;
        }, 3);
    }
}
