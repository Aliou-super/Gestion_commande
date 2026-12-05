<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\User;
use App\Support\ReferenceGenerator;
use DomainException;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    /**
     * Enregistre un encaissement partiel ou complet.
     * Le montant ne peut jamais dépasser le solde restant dû.
     *
     * @param  array<string, mixed>  $data
     */
    public function record(Order $order, array $data, User $user): Payment
    {
        return DB::transaction(function () use ($order, $data, $user) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $allowedStatuses = [
                OrderStatus::Confirmed,
                OrderStatus::Preparing,
                OrderStatus::Shipped,
                OrderStatus::Delivered,
            ];

            if (! in_array($locked->status, $allowedStatuses, true)) {
                throw new DomainException('Un paiement ne peut être enregistré que sur une commande validée, en cours ou livrée.');
            }

            $amount = round((float) ($data['amount'] ?? 0), 2);

            if ($amount <= 0) {
                throw new DomainException('Le montant du paiement doit être supérieur à zéro.');
            }

            $remaining = round((float) $locked->total - (float) $locked->paid_amount, 2);

            if ($amount > $remaining + 0.009) {
                throw new DomainException(sprintf(
                    'Le montant saisi (%s €) dépasse le solde restant dû (%s €).',
                    number_format($amount, 2, ',', ' '),
                    number_format($remaining, 2, ',', ' ')
                ));
            }

            $payment = Payment::create([
                'reference' => ReferenceGenerator::make('PAY', Payment::class),
                'order_id' => $locked->id,
                'user_id' => $user->id,
                'type' => PaymentType::Payment,
                'method' => $data['method'] ?? 'cash',
                'amount' => $amount,
                'status' => PaymentRecordStatus::Completed,
                'paid_at' => $data['paid_at'] ?? now(),
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncPaymentStatus($locked);

            return $payment->load('user');
        });
    }

    /**
     * Enregistre un remboursement (total ou partiel) sans supprimer l'encaissement d'origine.
     *
     * @param  array<string, mixed>  $data
     */
    public function refund(Order $order, array $data, User $user): Payment
    {
        return DB::transaction(function () use ($order, $data, $user) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [OrderStatus::Delivered, OrderStatus::Cancelled], true)) {
                throw new DomainException('Un remboursement direct est réservé aux commandes livrées ou annulées. Utilisez l’annulation pour une commande en cours.');
            }

            $netPaid = round((float) $locked->paid_amount, 2);

            if ($netPaid <= 0) {
                throw new DomainException('Aucun montant encaissé ne peut être remboursé sur cette commande.');
            }

            $amount = round((float) ($data['amount'] ?? 0), 2);

            if ($amount <= 0) {
                throw new DomainException('Le montant du remboursement doit être supérieur à zéro.');
            }

            if ($amount > $netPaid + 0.009) {
                throw new DomainException(sprintf(
                    'Le remboursement (%s €) ne peut pas dépasser le montant net encaissé (%s €).',
                    number_format($amount, 2, ',', ' '),
                    number_format($netPaid, 2, ',', ' ')
                ));
            }

            $payment = Payment::create([
                'reference' => ReferenceGenerator::make('REF', Payment::class),
                'order_id' => $locked->id,
                'user_id' => $user->id,
                'type' => PaymentType::Refund,
                'method' => $data['method'] ?? 'cash',
                'amount' => $amount,
                'status' => PaymentRecordStatus::Completed,
                'paid_at' => $data['paid_at'] ?? now(),
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncPaymentStatus($locked);

            $locked->refresh();

            if ((float) $locked->paid_amount <= 0 && $locked->status === OrderStatus::Delivered) {
                $locked->update(['status' => OrderStatus::Refunded]);

                OrderStatusHistory::create([
                    'order_id' => $locked->id,
                    'user_id' => $user->id,
                    'from_status' => OrderStatus::Delivered->value,
                    'to_status' => OrderStatus::Refunded->value,
                    'comment' => 'Remboursement intégral de la commande.',
                ]);
            }

            return $payment->load('user');
        });
    }

    private function syncPaymentStatus(Order $order): void
    {
        $payments = (float) Payment::query()
            ->where('order_id', $order->id)
            ->where('status', PaymentRecordStatus::Completed)
            ->where('type', PaymentType::Payment)
            ->sum('amount');

        $refunds = (float) Payment::query()
            ->where('order_id', $order->id)
            ->where('status', PaymentRecordStatus::Completed)
            ->where('type', PaymentType::Refund)
            ->sum('amount');

        $net = round(max(0, $payments - $refunds), 2);

        $status = match (true) {
            $net <= 0 && $refunds > 0 => PaymentStatus::Refunded,
            $net <= 0 => PaymentStatus::Unpaid,
            $net + 0.009 >= (float) $order->total => PaymentStatus::Paid,
            default => PaymentStatus::Partial,
        };

        $order->forceFill([
            'paid_amount' => $net,
            'payment_status' => $status,
        ])->save();
    }
}
