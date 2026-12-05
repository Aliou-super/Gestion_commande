<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentType;
use App\Models\Client;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function data(): array
    {
        $payments = (float) Payment::query()
            ->where('status', PaymentRecordStatus::Completed)
            ->where('type', PaymentType::Payment)
            ->sum('amount');

        $refunds = (float) Payment::query()
            ->where('status', PaymentRecordStatus::Completed)
            ->where('type', PaymentType::Refund)
            ->sum('amount');

        $revenue = round($payments - $refunds, 2);

        $ordersTotal = (float) Order::query()->active()->sum('total');
        $ordersPaid = (float) Order::query()->active()->sum('paid_amount');

        $stats = [
            'revenue' => $revenue,
            'orders_count' => Order::query()->count(),
            'active_orders' => Order::query()->active()->count(),
            'pending_orders' => Order::query()->where('status', OrderStatus::Pending)->count(),
            'delivered_orders' => Order::query()->where('status', OrderStatus::Delivered)->count(),
            'cancelled_orders' => Order::query()->where('status', OrderStatus::Cancelled)->count(),
            'clients_count' => Client::query()->count(),
            'products_count' => Product::query()->count(),
            'low_stock_count' => Product::query()->active()->lowStock()->where('stock', '>', 0)->count(),
            'out_of_stock_count' => Product::query()->active()->where('stock', 0)->count(),
            'outstanding' => round(max(0, $ordersTotal - $ordersPaid), 2),
            'average_basket' => round((float) Order::query()->active()->avg('total'), 2),
            'today_revenue' => $this->revenueBetween(now()->startOfDay(), now()->endOfDay()),
            'month_revenue' => $this->revenueBetween(now()->startOfMonth(), now()->endOfMonth()),
        ];

        return [
            'stats' => $stats,
            'monthly' => $this->monthlySeries(),
            'recentOrders' => Order::query()
                ->with(['client', 'user'])
                ->latest()
                ->limit(8)
                ->get(),
            'lowStock' => Product::query()
                ->active()
                ->lowStock()
                ->orderBy('stock')
                ->limit(6)
                ->get(),
            'topProducts' => $this->topProducts(),
            'topClients' => $this->topClients(),
            'latestPayments' => Payment::query()
                ->with(['order.client', 'user'])
                ->completed()
                ->latest('paid_at')
                ->limit(6)
                ->get(),
            'statusBreakdown' => $this->statusBreakdown(),
        ];
    }

    private function revenueBetween(Carbon $from, Carbon $to): float
    {
        $payments = (float) Payment::query()
            ->where('status', PaymentRecordStatus::Completed)
            ->whereBetween('paid_at', [$from, $to])
            ->where('type', PaymentType::Payment)
            ->sum('amount');

        $refunds = (float) Payment::query()
            ->where('status', PaymentRecordStatus::Completed)
            ->whereBetween('paid_at', [$from, $to])
            ->where('type', PaymentType::Refund)
            ->sum('amount');

        return round($payments - $refunds, 2);
    }

    /**
     * Série des 6 derniers mois : chiffre d'affaires net et nombre de commandes.
     *
     * @return array{labels: list<string>, revenue: list<float>, orders: list<int>}
     */
    private function monthlySeries(): array
    {
        $start = now()->startOfMonth()->subMonths(5);

        $payments = Payment::query()
            ->where('status', PaymentRecordStatus::Completed)
            ->where('paid_at', '>=', $start)
            ->get();

        $orders = Order::query()
            ->where('created_at', '>=', $start)
            ->get();

        $monthNames = [
            1 => 'janv.', 2 => 'févr.', 3 => 'mars', 4 => 'avr.', 5 => 'mai', 6 => 'juin',
            7 => 'juil.', 8 => 'août', 9 => 'sept.', 10 => 'oct.', 11 => 'nov.', 12 => 'déc.',
        ];

        $labels = [];
        $revenue = [];
        $orderCounts = [];

        for ($i = 0; $i < 6; $i++) {
            $month = $start->copy()->addMonths($i);
            $key = $month->format('Y-m');

            $labels[] = $monthNames[(int) $month->format('n')].' '.$month->format('Y');

            $revenue[] = round($payments
                ->filter(fn (Payment $payment) => $payment->paid_at->format('Y-m') === $key)
                ->sum(fn (Payment $payment) => $payment->type === PaymentType::Payment
                    ? (float) $payment->amount
                    : -(float) $payment->amount), 2);

            $orderCounts[] = $orders
                ->filter(fn (Order $order) => $order->created_at->format('Y-m') === $key)
                ->count();
        }

        return [
            'labels' => $labels,
            'revenue' => $revenue,
            'orders' => $orderCounts,
        ];
    }

    /**
     * @return Collection<int, object>
     */
    private function topProducts(): Collection
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotIn('orders.status', [OrderStatus::Cancelled->value, OrderStatus::Refunded->value])
            ->select('order_items.product_id', 'order_items.product_name')
            ->selectRaw('SUM(order_items.quantity) as quantity')
            ->selectRaw('SUM(order_items.line_total) as revenue')
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->orderByDesc('quantity')
            ->limit(5)
            ->get();
    }

    /**
     * @return Collection<int, object>
     */
    private function topClients(): Collection
    {
        return DB::table('orders')
            ->join('clients', 'clients.id', '=', 'orders.client_id')
            ->whereNotIn('orders.status', [OrderStatus::Cancelled->value, OrderStatus::Refunded->value])
            ->select('clients.id', 'clients.first_name', 'clients.last_name', 'clients.company')
            ->selectRaw('SUM(orders.paid_amount) as revenue')
            ->selectRaw('COUNT(orders.id) as orders_count')
            ->groupBy('clients.id', 'clients.first_name', 'clients.last_name', 'clients.company')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();
    }

    /**
     * @return array<string, int>
     */
    private function statusBreakdown(): array
    {
        return Order::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();
    }
}
