<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Requests\CancelOrderRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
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

    public function create(Request $request): View
    {
        return view('orders.create', array_merge($this->formData(), [
            'selectedClientId' => $request->integer('client_id'),
        ]));
    }

    public function store(StoreOrderRequest $request, OrderService $orderService): RedirectResponse
    {
        $order = $orderService->create(
            $request->validated(),
            $request->input('items', []),
            $request->user()
        );

        return redirect()->route('orders.show', $order)
            ->with('success', "Commande {$order->reference} créée en attente. Validez-la pour réserver le stock.");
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

        $canPay = in_array($order->status, [
            OrderStatus::Confirmed, OrderStatus::Preparing,
            OrderStatus::Shipped, OrderStatus::Delivered,
        ], true) && $order->remaining_amount > 0;

        $canRefund = in_array($order->status, [
            OrderStatus::Delivered, OrderStatus::Cancelled,
        ], true) && (float) $order->paid_amount > 0;

        return view('orders.show', [
            'order' => $order,
            'nextStatus' => $nextStatus,
            'canPay' => $canPay,
            'canRefund' => $canRefund,
            'canCancel' => $order->canBeCancelled(),
            'canEdit' => $order->status === OrderStatus::Pending,
            'paymentMethods' => PaymentMethod::options(),
        ]);
    }

    public function edit(Order $order): View|RedirectResponse
    {
        if ($order->status !== OrderStatus::Pending) {
            return redirect()->route('orders.show', $order)
                ->with('error', 'Seule une commande en attente peut être modifiée.');
        }

        $order->load('items');

        return view('orders.edit', array_merge($this->formData(), ['order' => $order]));
    }

    public function update(UpdateOrderRequest $request, Order $order, OrderService $orderService): RedirectResponse
    {
        $order = $orderService->update(
            $order,
            $request->validated(),
            $request->input('items', []),
            $request->user()
        );

        return redirect()->route('orders.show', $order)->with('success', 'Commande mise à jour avec succès.');
    }

    public function destroy(Order $order, OrderService $orderService): RedirectResponse
    {
        $orderService->delete($order);

        return redirect()->route('orders.index')
            ->with('success', 'Commande en attente supprimée.');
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
        $order->load(['client', 'items', 'payments.user', 'user']);

        return view('orders.invoice', ['order' => $order]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        $products = Product::query()
            ->active()
            ->with('categories')
            ->orderBy('name')
            ->get();

        return [
            'clients' => Client::query()->orderBy('last_name')->orderBy('first_name')->get(),
            'products' => $products,
            'productsJson' => $products->map(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'reference' => $product->reference,
                'price' => (float) $product->price,
                'stock' => $product->stock,
                'categories' => $product->categories->pluck('name')->join(', '),
            ])->values(),
        ];
    }
}
