<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Requests\CancelOrderRequest;
use App\Models\Client;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        $search = $request->string('search')->trim()->value();
        $status = $request->string('status')->value();
        $paymentStatus = $request->string('payment_status')->value();
        $clientId = $request->integer('client_id');
        $dateFrom = $request->date('date_from');
        $dateTo = $request->date('date_to');

        $orders = Order::query()
            ->with(['client', 'user'])
            ->search($search)
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($paymentStatus, fn ($query) => $query->where('payment_status', $paymentStatus))
            ->when($clientId, fn ($query) => $query->where('client_id', $clientId))
            ->when($dateFrom, fn ($query) => $query->whereDate('order_date', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('order_date', '<=', $dateTo))
            ->latest('order_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $statusCounts = Order::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return view('orders.index', [
            'orders' => $orders,
            'clients' => Client::query()->orderBy('last_name')->get(),
            'search' => $search,
            'status' => $status,
            'paymentStatus' => $paymentStatus,
            'clientId' => $clientId,
            'dateFrom' => $dateFrom?->toDateString(),
            'dateTo' => $dateTo?->toDateString(),
            'statusCounts' => $statusCounts,
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function show(Order $order): View
    {
        $order->load([
            'client',
            'user',
            'items.product',
            'payments.user',
            'statusHistories.user',
            'stockMovements.product',
        ]);

        $nextStatus = match ($order->status) {
            OrderStatus::Confirmed => OrderStatus::Preparing,
            OrderStatus::Preparing => OrderStatus::Shipped,
            OrderStatus::Shipped => OrderStatus::Delivered,
            default => null,
        };

        $canRefund = in_array($order->status, [
            OrderStatus::Delivered, OrderStatus::Cancelled,
        ], true) && (float) $order->paid_amount > 0;

        return view('orders.show', [
            'order' => $order,
            'nextStatus' => $nextStatus,
            'canRefund' => $canRefund,
            'canCancel' => $order->canBeCancelled(),
            'paymentMethods' => PaymentMethod::options(),
        ]);
    }

    public function confirm(Order $order, OrderService $orderService): RedirectResponse
    {
        $order = $orderService->confirm($order, request()->user());

        return redirect()->route('orders.show', $order)
            ->with('success', "Commande {$order->reference} validée : le stock a été réservé.");
    }

    public function advance(Order $order, OrderService $orderService): RedirectResponse
    {
        $order = $orderService->advance($order, request()->user());

        return redirect()->route('orders.show', $order)
            ->with('success', "Statut mis à jour : {$order->status->label()}.");
    }

    public function cancel(CancelOrderRequest $request, Order $order, OrderService $orderService): RedirectResponse
    {
        $order = $orderService->cancel(
            $order,
            $request->user(),
            $request->validated('reason'),
            $request->boolean('refund_paid'),
            $request->validated('refund_method')
        );

        return redirect()->route('orders.show', $order)
            ->with('success', "Commande {$order->reference} annulée. L’historique est conservé.");
    }

    public function invoice(Order $order): View
    {
        $user = request()->user();

        abort_unless($user !== null && ($user->isAdmin() || $order->isOwnedBy($user)), 403);

        $order->load(['client', 'items', 'payments.user', 'user']);

        return view('orders.invoice', ['order' => $order]);
    }
}
