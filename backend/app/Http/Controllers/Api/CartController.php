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
    // Lấy ID tài khoản từ phiên đăng nhập rồi tìm giỏ của người đó.
    // Nếu họ chưa từng thêm sản phẩm, API trả items: [] và chưa tạo bản ghi giỏ.
    public function show(Request $request): CartResource
    {
        $cart = Cart::where('user_id', $request->user()->getKey())
            ->with('items.product')
            ->first();

        return new CartResource($cart);
    }

    // Thêm sản phẩm vào giỏ. Nếu sản phẩm đã có, cộng số lượng gửi lên vào số cũ.
    // Ví dụ đang có 2 và thêm 3 thì cần đủ tồn kho cho cả 5 sản phẩm.
    public function store(StoreCartItemRequest $request): JsonResponse
    {
        $data = $request->validated();

        [$item, $created] = DB::transaction(function () use ($request, $data): array {
            $userId = $this->lockUser($request);
            $cart = Cart::firstOrCreate(['user_id' => $userId]);
            // Tìm dòng của sản phẩm trong giỏ. Nếu chưa có, chỉ chuẩn bị dòng mới để lưu sau khi kiểm tra.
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

    // Thay số lượng của dòng hàng đã chọn. Ví dụ đang có 5 và gửi 3 thì giỏ còn 3.
    // Chỉ khi tăng số lượng mới cần kiểm tra sản phẩm còn bán và đủ hàng.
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

    // Xóa dòng hàng theo ID trong URL sau khi xác nhận nó thuộc giỏ của người đang đăng nhập.
    // HTTP 204 báo đã xóa thành công và không có dữ liệu trả về.
    public function destroy(Request $request, int $item): Response
    {
        DB::transaction(function () use ($request, $item): void {
            $this->ownedItem($this->lockUser($request), $item)->delete();
        }, 3);

        return response()->noContent();
    }

    // Dọn hết sản phẩm trong giỏ của người đang đăng nhập để họ có thể bắt đầu lại.
    // Bản ghi giỏ vẫn được giữ để lần thêm sản phẩm tiếp theo có thể dùng lại.
    public function clear(Request $request): Response
    {
        DB::transaction(function () use ($request): void {
            $cart = Cart::where('user_id', $this->lockUser($request))->first();
            $cart?->items()->delete();
        }, 3);

        return response()->noContent();
    }

    // Cho mỗi tài khoản xử lý từng yêu cầu ghi giỏ một. Nếu hai yêu cầu đến cùng lúc,
    // yêu cầu sau đợi yêu cầu trước lưu xong rồi mới đọc và cập nhật giỏ.
    private function lockUser(Request $request): int
    {
        $user = User::query()->lockForUpdate()->findOrFail($request->user()->getKey());
        abort_unless($user->isActive(), 403, 'Tài khoản đã bị khóa.');

        return (int) $user->getKey();
    }

    // Tìm dòng hàng theo ID trong phạm vi giỏ của chính người đang đăng nhập.
    // ID sai hoặc ID thuộc giỏ người khác đều cho kết quả 404.
    private function ownedItem(int $userId, int $itemId): CartItem
    {
        return CartItem::whereHas('cart', fn ($cart) => $cart->where('user_id', $userId))
            ->findOrFail($itemId);
    }

    // Kiểm tra sản phẩm còn bán và tồn kho đủ cho số lượng muốn để trong giỏ.
    // Nếu một trong hai điều kiện không đạt, Laravel trả lỗi 422 trước khi lưu giỏ.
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
