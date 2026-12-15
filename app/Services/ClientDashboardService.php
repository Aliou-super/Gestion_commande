<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;

class ClientDashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function data(User $user): array
    {
        $orders = Order::query()->forUser($user);

        $activeStatuses = [
            OrderStatus::Confirmed,
            OrderStatus::Preparing,
            OrderStatus::Shipped,
        ];

        $activeOrders = (clone $orders)->whereIn('status', $activeStatuses);

        $stats = [
            'orders_count' => (clone $orders)->count(),
            'pending_orders' => (clone $orders)->where('status', OrderStatus::Pending)->count(),
            'active_orders' => (clone $activeOrders)->count(),
            'delivered_orders' => (clone $orders)->where('status', OrderStatus::Delivered)->count(),
            'paid_total' => (float) (clone $orders)->whereNotIn('status', [
                OrderStatus::Cancelled, OrderStatus::Refunded,
            ])->sum('paid_amount'),
            'outstanding' => max(0, (float) (clone $activeOrders)->sum('total') - (float) (clone $activeOrders)->sum('paid_amount')),
        ];

        $recentOrders = (clone $orders)
            ->with(['items', 'client'])
            ->latest('order_date')
            ->latest('id')
            ->limit(5)
            ->get();

        $latestPayments = Payment::query()
            ->whereHas('order', fn ($query) => $query->forUser($user))
            ->with('order')
            ->latest('paid_at')
            ->limit(5)
            ->get();

        $catalogue = Product::query()
            ->active()
            ->with('categories')
            ->where('stock', '>', 0)
            ->latest('id')
            ->limit(6)
            ->get();

        return [
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'latestPayments' => $latestPayments,
            'catalogue' => $catalogue,
        ];
    }
}
