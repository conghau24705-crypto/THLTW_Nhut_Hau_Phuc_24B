<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PlaceOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\CustomerAccount;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    // GET /api/orders: chỉ trả các hóa đơn thuộc User đang đăng nhập.
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = $this->validatedPerPage($request);

        $orders = Order::query()
            ->where(CustomerAccount::owner($request->user()))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return OrderResource::collection($orders);
    }

    public function store(PlaceOrderRequest $request, CheckoutService $checkout): JsonResponse
    {
        $order = $checkout->place($request->user(), $request->validated());

        return (new OrderResource($order))->response()->setStatusCode(201);
    }

    // GET /api/admin/orders: quản trị viên xem danh sách hóa đơn có phân trang.
    public function adminIndex(Request $request): AnonymousResourceCollection
    {
        $perPage = $this->validatedPerPage($request);

        $orders = Order::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return OrderResource::collection($orders);
    }

    // Giới hạn kích thước trang để tránh truy vấn danh sách quá lớn.
    private function validatedPerPage(Request $request): int
    {
        $data = $request->validate([
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ], [
            'per_page.integer' => 'Số dòng mỗi trang phải là số nguyên.',
            'per_page.between' => 'Số dòng mỗi trang phải từ 1 đến 100.',
        ]);

        return (int) ($data['per_page'] ?? 15);
    }
}
