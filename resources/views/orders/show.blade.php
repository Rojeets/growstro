@extends('layouts.app')

@section('title', 'Order ' . $order->order_number)

@section('content')
<div class="px-4 py-6 sm:px-0">
    <div class="flex justify-between items-center mb-6">
        <div>
            <a href="{{ route('orders.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Back to Orders</a>
            <h1 class="text-2xl font-bold text-gray-900">Order {{ $order->order_number }}</h1>
        </div>
        <div class="flex space-x-3">
            <span class="px-3 py-1 text-sm font-semibold rounded-full
                @if($order->status === 'pending') bg-yellow-100 text-yellow-800
                @elseif($order->status === 'preparing') bg-blue-100 text-blue-800
                @elseif($order->status === 'ready') bg-green-100 text-green-800
                @elseif($order->status === 'completed') bg-gray-100 text-gray-800
                @else bg-red-100 text-red-800
                @endif">
                {{ ucfirst($order->status) }}
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2">
            <div class="bg-white shadow rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Order Items</h3>
                </div>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Item</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Qty</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Price</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($order->items as $item)
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900">{{ $item->menuItem->name }}</div>
                                    @if($item->special_instructions)
                                        <div class="text-xs text-orange-600">Note: {{ $item->special_instructions }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ $item->quantity }}</td>
                                <td class="px-6 py-4 text-sm text-gray-500">NPR {{ number_format($item->unit_price, 2) }}</td>
                                <td class="px-6 py-4 text-sm text-gray-900">NPR {{ number_format($item->total_price, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($order->notes)
                <div class="mt-4 bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                    <h4 class="text-sm font-medium text-yellow-800">Order Notes</h4>
                    <p class="text-sm text-yellow-700 mt-1">{{ $order->notes }}</p>
                </div>
            @endif
        </div>

        <div class="space-y-6">
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Order Summary</h3>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Table</span>
                        <span class="font-medium">{{ $order->table?->table_number ?? 'N/A' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Waiter</span>
                        <span class="font-medium">{{ $order->creator->name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Subtotal</span>
                        <span>NPR {{ number_format($order->total_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Tax (13%)</span>
                        <span>NPR {{ number_format($order->tax_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between border-t pt-2 font-bold text-lg">
                        <span>Grand Total</span>
                        <span>NPR {{ number_format($order->grand_total, 2) }}</span>
                    </div>
                </div>
            </div>

            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Payment</h3>
                @if($order->payment)
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-500">Method</span>
                            <span class="font-medium">{{ ucfirst($order->payment->payment_method) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Status</span>
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                @if($order->payment->status === 'completed') bg-green-100 text-green-800
                                @elseif($order->payment->status === 'pending') bg-yellow-100 text-yellow-800
                                @else bg-red-100 text-red-800
                                @endif">
                                {{ ucfirst($order->payment->status) }}
                            </span>
                        </div>
                        @if($order->payment->esewa_transaction_code)
                            <div class="flex justify-between">
                                <span class="text-gray-500">eSewa TXN</span>
                                <span class="font-medium">{{ $order->payment->esewa_transaction_code }}</span>
                            </div>
                        @endif
                    </div>
                @else
                    @if($order->status !== 'cancelled')
                        <form action="{{ route('payments.initiate', $order) }}" method="POST" class="space-y-3">
                            @csrf
                            <select name="method" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                <option value="esewa">Pay with eSewa</option>
                                <option value="khalti">Pay with Khalti</option>
                                <option value="cash">Cash Payment</option>
                            </select>
                            <button type="submit" class="w-full bg-indigo-600 text-white py-2 px-4 rounded-md hover:bg-indigo-700">
                                Initiate Payment
                            </button>
                        </form>
                    @endif
                @endif
            </div>

            @if(!$order->isCompleted() && !$order->isCancelled())
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Update Status</h3>
                    <form action="{{ route('orders.update-status', $order) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm mb-3">
                            <option value="pending" {{ $order->status === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="preparing" {{ $order->status === 'preparing' ? 'selected' : '' }}>Preparing</option>
                            <option value="ready" {{ $order->status === 'ready' ? 'selected' : '' }}>Ready</option>
                            <option value="completed" {{ $order->status === 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="cancelled" {{ $order->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                        <button type="submit" class="w-full bg-gray-600 text-white py-2 px-4 rounded-md hover:bg-gray-700">
                            Update Status
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
