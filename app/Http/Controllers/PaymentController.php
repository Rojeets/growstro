<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\PaymentGatewayFactory;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index()
    {
        $payments = Payment::with(['order'])
            ->latest()
            ->paginate(20);

        return view('payments.index', compact('payments'));
    }

    public function initiate(Request $request, Order $order)
    {
        $validated = $request->validate([
            'method' => 'required|in:esewa,khalti,cash',
        ]);

        $gateway = PaymentGatewayFactory::make($validated['method']);

        $result = $gateway->initiate($order, $request);

        if ($validated['method'] === 'esewa') {
            return view('payments.esewa_redirect', [
                'order' => $order,
                'form_data' => $result['form_data'],
                'action_url' => $result['action_url'],
            ]);
        }

        if ($validated['method'] === 'khalti' && isset($result['payment_url'])) {
            return redirect($result['payment_url']);
        }

        return redirect()->route('orders.show', $order)
            ->with('success', $result['message'] ?? 'Payment initiated');
    }

    public function esewaCallback(Request $request)
    {
        $gateway = PaymentGatewayFactory::make('esewa');
        $result = $gateway->verify($request);

        if ($result['success']) {
            return redirect()->route('orders.show', $result['payment']->order_id)
                ->with('success', 'Payment completed successfully via eSewa!');
        }

        $payment = Payment::where('transaction_id', $request->input('transaction_uuid'))->first();
        $orderId = $payment?->order_id ?? null;

        if ($orderId) {
            return redirect()->route('orders.show', $orderId)
                ->with('error', 'Payment verification failed. Please try again.');
        }

        return redirect()->route('orders.index')
            ->with('error', 'Payment verification failed. Please try again.');
    }

    public function esewaFailure(Request $request)
    {
        return redirect()->route('orders.index')
            ->with('error', 'Payment was cancelled or failed.');
    }

    public function khaltiCallback(Request $request)
    {
        $gateway = PaymentGatewayFactory::make('khalti');
        $result = $gateway->verify($request);

        if ($result['success']) {
            return redirect()->route('orders.show', $result['payment']->order_id)
                ->with('success', 'Payment completed successfully via Khalti!');
        }

        return redirect()->route('orders.index')
            ->with('error', $result['message'] ?? 'Khalti payment verification failed.');
    }

    public function confirmCash(Request $request, Payment $payment)
    {
        if ($payment->payment_method !== 'cash') {
            abort(400, 'This is not a cash payment.');
        }

        $gateway = PaymentGatewayFactory::make('cash');
        $result = $gateway->verify(new Request(['payment_id' => $payment->id]));

        if ($result['success']) {
            return back()->with('success', 'Cash payment confirmed.');
        }

        return back()->with('error', 'Could not confirm payment.');
    }
}
