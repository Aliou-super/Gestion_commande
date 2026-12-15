<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyOrderController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $status = $request->string('status')->value();

        $orders = Order::query()
            ->forUser($user)
            ->with(['items', 'payments'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('order_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $base = Order::query()->forUser($user);

        return view('account.orders.index', [
            'orders' => $orders,
            'status' => $status,
            'statuses' => OrderStatus::cases(),
            'stats' => [
                'total' => (clone $base)->count(),
                'pending' => (clone $base)->where('status', OrderStatus::Pending)->count(),
                'active' => (clone $base)->whereIn('status', [
                    OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::Shipped,
                ])->count(),
                'delivered' => (clone $base)->where('status', OrderStatus::Delivered)->count(),
                'paid' => (float) (clone $base)->whereNotIn('status', [
                    OrderStatus::Cancelled, OrderStatus::Refunded,
                ])->sum('paid_amount'),
                'outstanding' => (float) (clone $base)->whereIn('status', [
                    OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::Shipped,
                ])->sum('total') - (float) (clone $base)->whereIn('status', [
                    OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::Shipped,
                ])->sum('paid_amount'),
            ],
        ]);
    }

    public function show(Order $order): View
    {
        $this->authorizeOrder($order);

        $order->load([
            'client',
            'user',
            'items.product',
            'payments.user',
            'statusHistories.user',
        ]);

        $canPay = in_array($order->status, [
            OrderStatus::Confirmed, OrderStatus::Preparing,
            OrderStatus::Shipped, OrderStatus::Delivered,
        ], true) && $order->remaining_amount > 0;

        return view('account.orders.show', [
            'order' => $order,
            'canPay' => $canPay,
            'canCancel' => $order->status === OrderStatus::Pending,
            'paymentMethods' => PaymentMethod::options(),
        ]);
    }

    public function cancel(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        $this->authorizeOrder($order);

        if ($order->status !== OrderStatus::Pending) {
            return back()->with('error', 'Vous pouvez annuler uniquement une commande encore en attente de validation. Contactez le fournisseur pour toute autre demande.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $order = $orderService->cancel($order, $request->user(), $validated['reason']);

        return redirect()->route('my-orders.show', $order)
            ->with('success', "Commande {$order->reference} annulée.");
    }

    private function authorizeOrder(Order $order): void
    {
        $user = request()->user();

        abort_unless($user !== null && ($user->isAdmin() || $order->isOwnedBy($user)), 403);
    }
}
