<?php

namespace App\Services\Payments;

use App\Interfaces\PaymentGatewayInterface;
use InvalidArgumentException;

class PaymentGatewayFactory
{
    public static function make(string $gateway): PaymentGatewayInterface
    {
        return match (strtolower($gateway)) {
            'esewa' => new EsewaGateway(),
            'khalti' => new KhaltiGateway(),
            'cash' => new CashOnDeliveryGateway(),
            default => throw new InvalidArgumentException("Payment gateway [{$gateway}] is not supported."),
        };
    }
}
