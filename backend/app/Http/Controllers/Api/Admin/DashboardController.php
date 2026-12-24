<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Member;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Services\OrderDetailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController
{
    public function __invoke(Request $request): JsonResponse
    {
        $today = now('Asia/Ho_Chi_Minh')->startOfDay()->toImmutable();
        $databaseTimezone = config('app.timezone');
        $orders = Order::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')
            ->pluck('total', 'status');
        $paid = Order::query()->where('payment_status', OrderDetailService::PAID)
            ->where('status', '!=', OrderStatus::Cancelled->value);
        $products = Product::active();
        $lowStock = (clone $products)->where('stock', '<=', 5);
        $days = [];

        $period = (int) $request->query('period', 7);
        $period = in_array($period, [7, 14, 30], true) ? $period : 7;
        $firstDay = $today->subDays($period - 1);
        $localDate = "DATE(CONVERT_TZ(created_at, ?, '+07:00'))";
        $isPaid = 'payment_status = ? AND status != ?';
        $byDay = Order::query()
            ->where('created_at', '>=', $firstDay->setTimezone($databaseTimezone))
            ->where('created_at', '<', $today->addDay()->setTimezone($databaseTimezone))
            ->selectRaw("$localDate as local_day, COUNT(*) as orders", [$today->setTimezone($databaseTimezone)->format('P')])
            ->selectRaw("SUM(CASE WHEN $isPaid THEN 1 ELSE 0 END) as paid_orders", [OrderDetailService::PAID, OrderStatus::Cancelled->value])
            ->selectRaw("SUM(CASE WHEN $isPaid THEN total ELSE 0 END) as paid_total", [OrderDetailService::PAID, OrderStatus::Cancelled->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as shipping', [OrderStatus::Shipping->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as cancelled', [OrderStatus::Cancelled->value])
            ->groupBy('local_day')->get()->keyBy('local_day');

        for ($offset = $period - 1; $offset >= 0; $offset--) {
            $day = $today->subDays($offset);
            $data = $byDay->get($day->toDateString());
            $days[] = [
                'date' => $day->toDateString(),
                'orders' => (int) ($data?->orders ?? 0),
                'paid_orders' => (int) ($data?->paid_orders ?? 0),
                'paid_total' => $data?->paid_total ?? 0,
                'shipping' => (int) ($data?->shipping ?? 0),
                'cancelled' => (int) ($data?->cancelled ?? 0),
            ];
        }

        return response()->json([
            'order_count' => $orders->sum(),
            'pending_count' => (int) ($orders[OrderStatus::Pending->value] ?? 0),
            'paid_order_total' => $paid->sum('total'),
            'active_products' => $products->count(),
            'out_of_stock' => (clone $products)->where('stock', 0)->count(),
            'low_stock_count' => (clone $lowStock)->count(),
            'members' => Member::count(),
            'order_statuses' => $orders,
            'order_days' => $days,
            'low_stock_products' => $lowStock->orderBy('stock')->orderBy('id')
                ->limit(5)->get(['id', 'name', 'sku', 'stock']),
        ]);
    }
}
