<?php

namespace App\Services;

use App\Models\CustomerAccount;
use App\Models\Member;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\OrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class OrderDetailService
{
    public const PAID = 1;

    public function find(int $orderId, User|Member|null $account = null): Order
    {
        $order = $this->orders($orderId, $account)->first();
        abort_if($order === null, 404, 'Không tìm thấy hóa đơn.');

        return $order;
    }

    public function changeStatus(int $orderId, OrderStatus $next): Order
    {
        return $this->transition($orderId, $next);
    }

    public function cancel(int $orderId, User|Member $account): Order
    {
        return $this->transition($orderId, OrderStatus::Cancelled, $account);
    }

    public function markPaid(int $orderId): Order
    {
        return DB::transaction(function () use ($orderId): Order {
            $order = $this->lockOrder($orderId);
            $status = $this->status($order);
            abort_unless(
                in_array($status, [OrderStatus::Confirmed, OrderStatus::Shipping], true),
                409,
                'Chỉ ghi nhận thanh toán cho đơn đã xác nhận hoặc đang giao.'
            );

            $paymentStatus = $order->payment_status;
            if ($paymentStatus === self::PAID) {
                return $order;
            }
            abort_unless(in_array($paymentStatus, [null, 0], true), 409, 'Trạng thái thanh toán hiện tại không hợp lệ.');

            // Ghi nhận thanh toán tách khỏi trạng thái giao hàng của đơn.
            $order->payment_status = self::PAID;
            $order->save();
            $this->recordHistory($order, $status, 'Đã ghi nhận thanh toán.');

            return $order;
        });
    }

    private function transition(int $orderId, OrderStatus $next, User|Member|null $account = null): Order
    {
        return DB::transaction(function () use ($orderId, $next, $account): Order {
            // Kiểm tra trạng thái sau khi khóa đơn để hủy và xác nhận không ghi đè nhau.
            $order = $this->lockOrder($orderId, $account);
            $current = $this->status($order);
            if ($current === $next && $next !== OrderStatus::Cancelled) {
                return $order;
            }

            if ($next === OrderStatus::Cancelled) {
                abort_unless(
                    $current === OrderStatus::Pending && in_array($order->payment_status, [null, 0], true),
                    409,
                    'Chỉ được hủy đơn chưa xác nhận và chưa thanh toán.'
                );
            }

            abort_unless($current->canChangeTo($next), 409, 'Không thể chuyển đơn sang trạng thái yêu cầu.');

            if ($next === OrderStatus::Cancelled && $order->stock_reserved) {
                foreach ($order->items()->orderBy('product_id')->get() as $item) {
                    Product::withTrashed()->whereKey($item->product_id)->increment('stock', $item->quantity);
                }
                $order->stock_reserved = false;
            }

            $order->status = $next->value;
            $order->save();
            $this->recordHistory($order, $next, $next === OrderStatus::Cancelled ? 'Người mua đã hủy đơn.' : null);

            return $order;
        });
    }

    private function orders(int $orderId, User|Member|null $account = null): Builder
    {
        return Order::query()->whereKey($orderId)
            ->when($account !== null, fn (Builder $query) => $query->where(CustomerAccount::owner($account)));
    }

    private function lockOrder(int $orderId, User|Member|null $account = null): Order
    {
        $order = $this->orders($orderId, $account)->lockForUpdate()->first();
        abort_if($order === null, 404, 'Không tìm thấy hóa đơn.');

        return $order;
    }

    private function status(Order $order): OrderStatus
    {
        $status = $order->status === null ? null : OrderStatus::tryFrom($order->status);
        abort_if($status === null, 409, 'Trạng thái hiện tại của đơn không hợp lệ.');

        return $status;
    }

    private function recordHistory(Order $order, OrderStatus $status, ?string $note): void
    {
        DB::table('order_status_histories')->insert([
            'order_id' => $order->getKey(),
            'status' => $status->value,
            'note' => $note,
            'created_at' => now(),
        ]);
    }
}
