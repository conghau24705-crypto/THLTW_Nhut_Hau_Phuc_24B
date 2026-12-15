<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderDetailResource;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Services\OrderDetailService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderDetailController extends Controller
{
    public function __construct(private readonly OrderDetailService $orders) {}

    public function show(Request $request, int $order): OrderDetailResource
    {
        return $this->detail($this->orders->find($order, $request->user()->getKey()));
    }

    public function showForAdmin(int $order): OrderDetailResource
    {
        return $this->detail($this->orders->find($order));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, int $order): OrderDetailResource
    {
        $status = OrderStatus::from((int) $request->validated('status'));

        return $this->detail($this->orders->changeStatus($order, $status));
    }

    public function updatePaymentStatus(Request $request, int $order): OrderDetailResource
    {
        $request->validate([
            'payment_status' => ['required', 'integer', Rule::in([OrderDetailService::PAID])],
        ]);

        return $this->detail($this->orders->markPaid($order));
    }

    public function cancel(Request $request, int $order): OrderDetailResource
    {
        return $this->detail($this->orders->cancel($order, $request->user()->getKey()));
    }

    private function detail(Order $order): OrderDetailResource
    {
        $order->load(['items' => fn (HasMany $items) => $items->orderBy('id')]);

        return new OrderDetailResource($order);
    }
}
