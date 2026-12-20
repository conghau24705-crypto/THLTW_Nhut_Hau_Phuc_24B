<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Http\Resources\CartItemResource;
use App\Http\Resources\CartResource;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function show(Request $request): CartResource
    {
        $cart = Cart::where('user_id', $request->user()->getKey())
            ->with('items.product')
            ->first();

        return new CartResource($cart);
    }

    // Khóa tài khoản trước khi tìm hoặc tạo giỏ để các yêu cầu thêm được cộng tuần tự.
    public function store(StoreCartItemRequest $request): JsonResponse
    {
        $data = $request->validated();

        [$item, $created] = DB::transaction(function () use ($request, $data): array {
            $userId = $this->lockUser($request);
            $cart = Cart::firstOrCreate(['user_id' => $userId]);
            $item = $cart->items()->firstOrNew(['product_id' => $data['product_id']]);
            $quantity = ($item->quantity ?? 0) + (int) $data['quantity'];
            $product = $this->productForIncrease((int) $data['product_id'], $quantity);
            $created = ! $item->exists;

            $item->quantity = $quantity;
            $item->save();

            return [$item->setRelation('product', $product), $created];
        }, 3);

        return (new CartItemResource($item))->response()->setStatusCode($created ? 201 : 200);
    }

    // Chỉ kiểm tra tồn kho và trạng thái bán khi số lượng tăng.
    public function update(UpdateCartItemRequest $request, int $item): CartItemResource
    {
        $quantity = (int) $request->validated('quantity');
        $cartItem = DB::transaction(function () use ($request, $item, $quantity): CartItem {
            $cartItem = $this->ownedItem($this->lockUser($request), $item);
            if ($quantity > $cartItem->quantity) {
                $this->productForIncrease((int) $cartItem->product_id, $quantity);
            }

            $cartItem->update(['quantity' => $quantity]);

            return $cartItem->load('product');
        }, 3);

        return new CartItemResource($cartItem);
    }

    public function destroy(Request $request, int $item): Response
    {
        DB::transaction(function () use ($request, $item): void {
            $this->ownedItem($this->lockUser($request), $item)->delete();
        }, 3);

        return response()->noContent();
    }

    public function clear(Request $request): Response
    {
        DB::transaction(function () use ($request): void {
            $cart = Cart::where('user_id', $this->lockUser($request))->first();
            $cart?->items()->delete();
        }, 3);

        return response()->noContent();
    }

    private function lockUser(Request $request): int
    {
        $user = User::query()->lockForUpdate()->findOrFail($request->user()->getKey());
        abort_unless($user->isActive(), 403, 'Tài khoản đã bị khóa.');

        return (int) $user->getKey();
    }

    private function ownedItem(int $userId, int $itemId): CartItem
    {
        return CartItem::whereHas('cart', fn ($cart) => $cart->where('user_id', $userId))
            ->findOrFail($itemId);
    }

    private function productForIncrease(int $productId, int $quantity): Product
    {
        $product = Product::active()->lockForUpdate()->find($productId);
        if (! $product) {
            throw ValidationException::withMessages(['product_id' => 'Sản phẩm hiện không được bán.']);
        }
        if ($quantity > (int) $product->stock) {
            throw ValidationException::withMessages(['quantity' => 'Số lượng vượt quá tồn kho.']);
        }

        return $product;
    }
}
