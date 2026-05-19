<?php

namespace App\Services\Payments;

use App\Interfaces\PaymentGatewayInterface;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;

class CashOnDeliveryGateway implements PaymentGatewayInterface
{
    public function initiate(Order $order, Request $request): array
    {
        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'cash',
            'amount' => $order->grand_total,
            'status' => 'pending',
            'transaction_id' => 'CASH-' . $order->id . '-' . time(),
        ]);

        return [
            'payment' => $payment,
            'message' => 'Cash payment recorded. Collect cash from customer.',
        ];
    }

    public function verify(Request $request): array
    {
        $paymentId = $request->input('payment_id');

        $payment = Payment::where('id', $paymentId)
            ->where('payment_method', 'cash')
            ->where('status', 'pending')
            ->first();

        if (!$payment) {
            return ['success' => false, 'message' => 'Payment not found'];
        }

        $payment->update([
            'status' => 'completed',
            'paid_at' => now(),
        ]);

        $payment->order->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        return [
            'success' => true,
            'payment' => $payment,
            'message' => 'Cash payment confirmed',
        ];
    }

    public function refund(Payment $payment): array
    {
        $payment->update(['status' => 'refunded']);

        return [
            'success' => true,
            'message' => 'Cash refund recorded',
        ];
    }
}
