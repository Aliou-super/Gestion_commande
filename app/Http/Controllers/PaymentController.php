<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentType;
use App\Http\Requests\RefundPaymentRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->value();
        $type = $request->string('type')->value();
        $method = $request->string('method')->value();
        $dateFrom = $request->date('date_from');
        $dateTo = $request->date('date_to');

        $payments = Payment::query()
            ->with(['order.client', 'user'])
            ->when($search, fn ($query) => $query->whereHas('order', fn ($q) => $q->search($search)))
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($method, fn ($query) => $query->where('method', $method))
            ->when($dateFrom, fn ($query) => $query->whereDate('paid_at', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('paid_at', '<=', $dateTo))
            ->latest('paid_at')
            ->paginate(20)
            ->withQueryString();

        $completedPayments = (float) Payment::query()
            ->where('status', PaymentRecordStatus::Completed)
            ->where('type', PaymentType::Payment)
            ->sum('amount');

        $completedRefunds = (float) Payment::query()
            ->where('status', PaymentRecordStatus::Completed)
            ->where('type', PaymentType::Refund)
            ->sum('amount');

        return view('payments.index', [
            'payments' => $payments,
            'search' => $search,
            'type' => $type,
            'method' => $method,
            'dateFrom' => $dateFrom?->toDateString(),
            'dateTo' => $dateTo?->toDateString(),
            'methods' => PaymentMethod::options(),
            'stats' => [
                'payments' => $completedPayments,
                'refunds' => $completedRefunds,
                'net' => round($completedPayments - $completedRefunds, 2),
            ],
        ]);
    }

    public function mine(Request $request): View
    {
        $user = $request->user();

        $payments = Payment::query()
            ->with('order')
            ->whereHas('order', fn ($query) => $query->forUser($user))
            ->latest('paid_at')
            ->paginate(20);

        $completed = Payment::query()
            ->whereHas('order', fn ($query) => $query->forUser($user))
            ->where('status', PaymentRecordStatus::Completed);

        $paymentsTotal = (float) (clone $completed)->where('type', PaymentType::Payment)->sum('amount');
        $refundsTotal = (float) (clone $completed)->where('type', PaymentType::Refund)->sum('amount');

        return view('account.payments.index', [
            'payments' => $payments,
            'stats' => [
                'payments' => $paymentsTotal,
                'refunds' => $refundsTotal,
                'net' => round($paymentsTotal - $refundsTotal, 2),
            ],
        ]);
    }

    public function pay(StorePaymentRequest $request, Order $order, PaymentService $paymentService): RedirectResponse
    {
        $payment = $paymentService->record($order, $request->validated(), $request->user());

        return redirect()->route('my-orders.show', $order)
            ->with('success', 'Paiement '.$payment->reference.' enregistré : '.number_format((float) $payment->amount, 2, ',', ' ').' €.');
    }

    public function refund(RefundPaymentRequest $request, Order $order, PaymentService $paymentService): RedirectResponse
    {
        $payment = $paymentService->refund($order, $request->validated(), $request->user());

        return redirect()->route('orders.show', $order)
            ->with('success', 'Remboursement '.$payment->reference.' enregistré : '.number_format((float) $payment->amount, 2, ',', ' ').' €.');
    }
}
