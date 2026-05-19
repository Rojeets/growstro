<?php

namespace App\Interfaces;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;

interface PaymentGatewayInterface
{
    public function initiate(Order $order, Request $request): array;
    public function verify(Request $request): array;
    public function refund(Payment $payment): array;
}
