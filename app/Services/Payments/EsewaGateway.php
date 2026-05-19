<?php

namespace App\Services\Payments;

use App\Interfaces\PaymentGatewayInterface;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EsewaGateway implements PaymentGatewayInterface
{
    private string $merchantCode;
    private string $secretKey;
    private string $apiUrl;
    private string $statusUrl;

    public function __construct()
    {
        $this->merchantCode = config('services.esewa.merchant_code', 'EPAYTEST');
        $this->secretKey = config('services.esewa.secret_key', '8gBm/:&EnhH.1/q');
        $this->apiUrl = config('services.esewa.api_url', 'https://rc-epay.esewa.com.np/api/epay/main/v2/form');
        $this->statusUrl = config('services.esewa.status_url', 'https://rc-epay.esewa.com.np/api/epay/transaction/status/');
    }

    public function initiate(Order $order, Request $request): array
    {
        $amountInPaisa = (int) round($order->grand_total);
        $taxAmountInPaisa = (int) round($order->tax_amount);
        // $serviceChargeInPaisa = (int) round($order->discount_amount);
        $totalAmountInPaisa = $amountInPaisa + $taxAmountInPaisa ;

        $transactionUuid = 'GROWSTRO-' . $order->id . '-' . time() . '-' . rand(1000, 9999);

        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'esewa',
            'amount' => $order->grand_total,
            'status' => 'pending',
            'transaction_id' => $transactionUuid,
        ]);

        $message = "total_amount={$totalAmountInPaisa},transaction_uuid={$transactionUuid},product_code={$this->merchantCode}";
        $signature = base64_encode(hash_hmac('sha256', $message, $this->secretKey, true));

        $formData = [
            'amount' => $amountInPaisa,
            'tax_amount' => $taxAmountInPaisa,
            'service_charge' => 0,
            'total_amount' => $totalAmountInPaisa,
            'transaction_uuid' => $transactionUuid,
            'product_code' => $this->merchantCode,
            'product_service_charge' => '0',
            'product_delivery_charge' => '0',
            'success_url' => config('services.esewa.success_url'),
            'failure_url' => config('services.esewa.failure_url'),
            'signed_field_names' => 'total_amount,transaction_uuid,product_code',
            'signature' => $signature,
        ];

        return [
            'payment' => $payment,
            'form_data' => $formData,
            'action_url' => $this->apiUrl,
        ];
    }

    public function verify(Request $request): array
    {
        $data = $request->all();

        if (isset($data['data'])) {
            $decoded = json_decode(base64_decode($data['data']), true);
            if ($decoded) {
                $data = array_merge($data, $decoded);
            }
        }

        if (!isset($data['transaction_uuid']) || !isset($data['total_amount']) || !isset($data['product_code'])) {
            return ['success' => false, 'message' => 'Missing required parameters'];
        }

        $payment = Payment::where('transaction_id', $data['transaction_uuid'])
            ->where('status', 'pending')
            ->first();

        if (!$payment) {
            return ['success' => false, 'message' => 'Payment not found'];
        }

        $callbackStatus = $data['status'] ?? null;

        if ($callbackStatus === 'COMPLETE') {
            $transactionCode = $data['transaction_code'] ?? null;

            $payment->update([
                'status' => 'completed',
                'esewa_transaction_code' => $transactionCode,
                'gateway_response' => $data,
                'paid_at' => now(),
            ]);

            $payment->order->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            Log::info('eSewa payment verified', [
                'payment_id' => $payment->id,
                'transaction_code' => $transactionCode,
            ]);

            return [
                'success' => true,
                'payment' => $payment,
                'message' => 'Payment successful',
            ];
        }

        $payment->update([
            'status' => 'failed',
            'gateway_response' => $data,
        ]);

        Log::warning('eSewa payment failed', [
            'payment_id' => $payment->id,
            'response' => $data,
        ]);

        return [
            'success' => false,
            'message' => 'Payment verification failed',
            'response' => $data,
        ];
    }

    public function refund(Payment $payment): array
    {
        Log::info('eSewa refund requested', [
            'payment_id' => $payment->id,
            'transaction_code' => $payment->esewa_transaction_code,
        ]);

        return [
            'success' => false,
            'message' => 'Refund not available in demo mode. Contact eSewa support.',
        ];
    }

    public function generatePaymentForm(array $formData): string
    {
        $html = '<form id="esewa-payment-form" method="POST" action="' . $this->apiUrl . '">';

        foreach ($formData as $key => $value) {
            $html .= '<input type="hidden" name="' . $key . '" value="' . htmlspecialchars($value) . '">';
        }

        $html .= '</form>';
        $html .= '<script>document.getElementById("esewa-payment-form").submit();</script>';

        return $html;
    }
}
