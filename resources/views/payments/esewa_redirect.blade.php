@extends('layouts.app')

@section('title', 'eSewa Payment')

@section('content')
<div class="px-4 py-6 sm:px-0">
    <div class="max-w-md mx-auto">
        <div class="bg-white shadow rounded-lg p-6 text-center">
            <div class="mb-4">
                <img src="https://esewa.com.np/common/images/esewa_logo.png" alt="eSewa" class="h-12 mx-auto" onerror="this.style.display='none'">
            </div>
            <h2 class="text-xl font-bold text-gray-900 mb-2">Redirecting to eSewa</h2>
            <p class="text-gray-600 mb-4">You are being redirected to eSewa to complete your payment of <strong>NPR {{ number_format($order->grand_total, 2) }}</strong></p>
            <p class="text-sm text-gray-500">Order: {{ $order->order_number }}</p>

            <div class="mt-6 animate-pulse">
                <svg class="animate-spin h-8 w-8 text-indigo-600 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>
        </div>
    </div>
</div>

<form id="esewa-form" method="POST" action="{{ $action_url }}" style="display:none;">
    @foreach($form_data as $key => $value)
        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
    @endforeach
</form>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(function() {
            document.getElementById('esewa-form').submit();
        }, 1500);
    });
</script>
@endsection
