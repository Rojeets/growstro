@extends('layouts.customer')

@section('title', 'Track Order ' . $order->order_number)

@section('content')
<div class="px-4 py-6 sm:px-0">
    <div class="max-w-2xl mx-auto">
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="flex justify-between items-start mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">{{ $order->order_number }}</h1>
                    <p class="text-sm text-gray-500 mt-1">Table {{ $order->table?->table_number }}</p>
                </div>
                <div class="text-right">
                    <p class="text-sm text-gray-500">Placed</p>
                    <p class="text-sm font-medium">{{ $order->created_at->format('h:i A') }}</p>
                </div>
            </div>

            <div class="mb-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Order Status</h2>
                <div class="flex items-center justify-between">
                    <div class="flex-1">
                        <div class="flex items-center">
                            <div id="status-pending" class="w-8 h-8 rounded-full bg-indigo-600 text-white flex items-center justify-center font-bold text-sm">1</div>
                            <div class="ml-2">
                                <p class="text-sm font-medium text-gray-900">Pending</p>
                                <p class="text-xs text-gray-500">Order received</p>
                            </div>
                        </div>
                    </div>
                    <div class="flex-1 flex justify-center">
                        <div id="line-1" class="h-1 w-full bg-gray-200 rounded"></div>
                    </div>
                    <div class="flex-1 flex justify-center">
                        <div class="flex items-center">
                            <div id="status-preparing" class="w-8 h-8 rounded-full bg-gray-200 text-gray-500 flex items-center justify-center font-bold text-sm">2</div>
                            <div class="ml-2">
                                <p class="text-sm font-medium text-gray-500">Preparing</p>
                                <p class="text-xs text-gray-400">In the kitchen</p>
                            </div>
                        </div>
                    </div>
                    <div class="flex-1 flex justify-center">
                        <div id="line-2" class="h-1 w-full bg-gray-200 rounded"></div>
                    </div>
                    <div class="flex-1 flex justify-end">
                        <div class="flex items-center">
                            <div id="status-ready" class="w-8 h-8 rounded-full bg-gray-200 text-gray-500 flex items-center justify-center font-bold text-sm">3</div>
                            <div class="ml-2">
                                <p class="text-sm font-medium text-gray-500">Ready</p>
                                <p class="text-xs text-gray-400">Coming soon</p>
                            </div>
                        </div>
                    </div>
                    <div class="flex-1 flex justify-center">
                        <div id="line-3" class="h-1 w-full bg-gray-200 rounded"></div>
                    </div>
                    <div class="flex-1 flex justify-end">
                        <div class="flex items-center">
                            <div id="status-completed" class="w-8 h-8 rounded-full bg-gray-200 text-gray-500 flex items-center justify-center font-bold text-sm">4</div>
                            <div class="ml-2">
                                <p class="text-sm font-medium text-gray-500">Completed</p>
                                <p class="text-xs text-gray-400">Served</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="border-t pt-4">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Your Items</h2>
                <div class="space-y-3">
                    @foreach($order->items as $item)
                        <div class="flex justify-between items-center">
                            <div>
                                <span class="font-medium">{{ $item->menuItem->name }}</span>
                                <span class="text-gray-500 ml-1">x{{ $item->quantity }}</span>
                                @if($item->special_instructions)
                                    <p class="text-xs text-orange-600 mt-1">Note: {{ $item->special_instructions }}</p>
                                @endif
                            </div>
                            <span class="font-medium">Rs. {{ number_format($item->total_price, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="border-t mt-4 pt-4">
                @if($order->notes)
                    <p class="text-sm text-gray-600 mb-3"><span class="font-medium">Order note:</span> {{ $order->notes }}</p>
                @endif
                <div class="flex justify-between text-sm text-gray-600 mb-2">
                    <span>Subtotal</span>
                    <span>Rs. {{ number_format($order->total_amount, 2) }}</span>
                </div>
                <div class="flex justify-between text-sm text-gray-600 mb-2">
                    <span>Tax (13%)</span>
                    <span>Rs. {{ number_format($order->tax_amount, 2) }}</span>
                </div>
                <div class="flex justify-between text-lg font-bold text-gray-900 border-t pt-2">
                    <span>Total</span>
                    <span>Rs. {{ number_format($order->grand_total, 2) }}</span>
                </div>
                <p class="text-sm text-gray-500 mt-2 text-center">Pay at table when your order arrives</p>
            </div>
        </div>

        <div class="text-center">
            <a href="{{ route('customer.menu') }}" class="text-indigo-600 hover:text-indigo-800 text-sm font-medium">
                &larr; Back to Menu
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const orderId = {{ $order->id }};

    const pusher = new Pusher('{{ config("broadcasting.connections.reverb.key", "growstro-key") }}', {
        wsHost: window.location.hostname,
        wsPort: {{ config("broadcasting.connections.reverb.options.port", 8080) }},
        wssPort: {{ config("broadcasting.connections.reverb.options.port", 8080) }},
        forceTLS: false,
        enabledTransports: ['ws', 'wss'],
        disableStats: true,
        authEndpoint: '/broadcasting/auth',
        cluster: 'mt1',
    });

    const channel = pusher.subscribe('orders');

    channel.bind('order.status_changed', function(data) {
        if (data.order_id === orderId) {
            updateStatusUI(data.new_status);
        }
    });

    function updateStatusUI(status) {
        const statuses = ['pending', 'preparing', 'ready', 'completed'];
        const currentIndex = statuses.indexOf(status);

        statuses.forEach((s, i) => {
            const circle = document.getElementById('status-' + s);
            const label = circle?.parentElement?.querySelector('p:first-child');
            const sublabel = circle?.parentElement?.querySelector('p:last-child');

            if (i <= currentIndex) {
                circle.classList.remove('bg-gray-200', 'text-gray-500');
                circle.classList.add('bg-indigo-600', 'text-white');
                if (label) { label.classList.remove('text-gray-500'); label.classList.add('text-gray-900'); }
                if (sublabel) { sublabel.classList.remove('text-gray-400'); sublabel.classList.add('text-gray-500'); }
            } else {
                circle.classList.remove('bg-indigo-600', 'text-white');
                circle.classList.add('bg-gray-200', 'text-gray-500');
                if (label) { label.classList.remove('text-gray-900'); label.classList.add('text-gray-500'); }
                if (sublabel) { sublabel.classList.remove('text-gray-500'); sublabel.classList.add('text-gray-400'); }
            }
        });

        for (let i = 1; i <= 3; i++) {
            const line = document.getElementById('line-' + i);
            if (i <= currentIndex) {
                line.classList.remove('bg-gray-200');
                line.classList.add('bg-indigo-600');
            } else {
                line.classList.remove('bg-indigo-600');
                line.classList.add('bg-gray-200');
            }
        }
    }

    updateStatusUI('{{ $order->status }}');

    setInterval(function() {
        fetch('/customer/orders/{{ $order->id }}/track-api')
            .then(res => res.json())
            .then(data => {
                updateStatusUI(data.status);
            })
            .catch(() => {});
    }, 10000);
});
</script>
@endpush
