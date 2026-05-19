<?php

return [
    'esewa' => [
        'merchant_code' => env('ESEWA_MERCHANT_CODE', 'EPAYTEST'),
        'secret_key' => env('ESEWA_SECRET_KEY', '8gBm/:&EnhH.1/q'),
        'success_url' => env('ESEWA_SUCCESS_URL', 'http://localhost:8000/payment/esewa/success'),
        'failure_url' => env('ESEWA_FAILURE_URL', 'http://localhost:8000/payment/esewa/failure'),
        'api_url' => env('ESEWA_API_URL', 'https://rc-epay.esewa.com.np/api/epay/main/v2/form'),
        'status_url' => env('ESEWA_STATUS_URL', 'https://rc-epay.esewa.com.np/api/epay/transaction/status/'),
    ],

    'khalti' => [
        'public_key' => env('KHALTI_PUBLIC_KEY', ''),
        'secret_key' => env('KHALTI_SECRET_KEY', ''),
        'return_url' => env('KHALTI_RETURN_URL', 'http://localhost:8000/payment/khalti/verify'),
        'website_url' => env('APP_URL', 'http://localhost:8000'),
    ],
];
