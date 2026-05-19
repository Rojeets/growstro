<?php

namespace App\Services\Payments;

use App\Interfaces\PaymentGatewayInterface;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Neputer\Facades\Khalti;

class KhaltiGateway implements PaymentGatewayInterface
{
    private string $returnUrl;
    private string $websiteUrl;

    public function __construct()
    {
        $this->returnUrl = config('services.khalti.return_url', url('/payment/khalti/verify'));
        $this->websiteUrl = config('services.khalti.website_url', config('app.url'));
    }

    public function initiate(Order $order, Request $request): array
    {
        $amountInPaisa = (int) round($order->grand_total * 100);

        $merchantOrderId = 'GROWSTRO-' . $order->id . '-' . time();

        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'khalti',
            'amount' => $order->grand_total,
            'status' => 'pending',
            'transaction_id' => $merchantOrderId,
        ]);

        try {
            $response = Khalti::initiate(
                $this->returnUrl,
                $merchantOrderId,
                'Order #' . $order->id,
                $amountInPaisa
            );

            if (!isset($response->payment_url) || !isset($response->pidx)) {
                throw new \Exception('Invalid Khalti response');
            }

            $payment->update([
                'gateway_response' => [
                    'pidx' => $response->pidx,
                    'payment_url' => $response->payment_url,
                ],
            ]);

            return [
                'payment' => $payment,
                'payment_url' => $response->payment_url,
                'pidx' => $response->pidx,
            ];
        } catch (\Exception $e) {
            $payment->update(['status' => 'failed']);

            Log::error('Khalti payment initiation failed', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Failed to initiate Khalti payment: ' . $e->getMessage(),
            ];
        }
    }

    public function verify(Request $request): array
    {
        $pidx = $request->get('pidx');

        if (!$pidx) {
            return ['success' => false, 'message' => 'Missing payment ID (pidx)'];
        }

        $payment = Payment::where('gateway_response->pidx', $pidx)
            ->where('status', 'pending')
            ->first();

        if (!$payment) {
            return ['success' => false, 'message' => 'Payment not found'];
        }

        try {
            $response = Khalti::lookup($pidx);

            if (!$response || !is_array($response)) {
                throw new \Exception('Invalid lookup response');
            }

            $status = $response['status'] ?? '';
            $validStatuses = ['Completed', 'COMPLETED', 'completed', 'Success', 'SUCCESS', 'success'];

            if (!in_array($status, $validStatuses)) {
                $payment->update([
                    'status' => 'failed',
                    'gateway_response' => $response,
                ]);

                return [
                    'success' => false,
                    'message' => 'Payment failed with status: ' . $status,
                ];
            }

            $totalAmount = ($response['total_amount'] ?? 0) / 100;
            $transactionId = $response['transaction_id'] ?? null;

            $payment->update([
                'status' => 'completed',
                'transaction_id' => $transactionId ?? $payment->transaction_id,
                'gateway_response' => $response,
                'paid_at' => now(),
            ]);

            $payment->order->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            Log::info('Khalti payment verified', [
                'payment_id' => $payment->id,
                'transaction_id' => $transactionId,
            ]);

            return [
                'success' => true,
                'payment' => $payment,
                'message' => 'Payment successful',
            ];
        } catch (\Exception $e) {
            Log::error('Khalti payment verification failed', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Payment verification failed: ' . $e->getMessage(),
            ];
        }
    }

    public function refund(Payment $payment): array
    {
        Log::info('Khalti refund requested', [
            'payment_id' => $payment->id,
            'transaction_id' => $payment->transaction_id,
        ]);

        $gatewayResponse = $payment->gateway_response;
        $pidx = $gatewayResponse['pidx'] ?? null;

        if (!$pidx) {
            return [
                'success' => false,
                'message' => 'Cannot refund: missing Khalti pidx',
            ];
        }

        return [
            'success' => false,
            'message' => 'Refund not available in demo mode. Contact Khalti support.',
        ];
    }
}
