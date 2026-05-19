@extends('layouts.app')

@section('title', 'Kitchen Display')

@section('content')
<div class="px-4 py-6 sm:px-0">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Kitchen Display</h1>
        <div class="flex items-center space-x-2">
            <span class="relative flex h-3 w-3">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-3 w-3 bg-green-500"></span>
            </span>
            <span class="text-sm text-gray-600">Live</span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6" id="kitchen-board">
        {{-- Pending Orders --}}
        <div class="bg-yellow-50 rounded-lg p-4">
            <h2 class="text-lg font-semibold text-yellow-800 mb-4 flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Pending ({{ $pendingOrders->where('status', 'pending')->count() }})
            </h2>
            <div id="pending-orders" class="space-y-4">
                @foreach($pendingOrders->where('status', 'pending') as $order)
                    @include('kitchen.partials.order-card', ['order' => $order, 'status' => 'pending'])
                @endforeach
            </div>
        </div>

        {{-- Preparing Orders --}}
        <div class="bg-blue-50 rounded-lg p-4">
            <h2 class="text-lg font-semibold text-blue-800 mb-4 flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/>
                </svg>
                Preparing ({{ $pendingOrders->where('status', 'preparing')->count() }})
            </h2>
            <div id="preparing-orders" class="space-y-4">
                @foreach($pendingOrders->where('status', 'preparing') as $order)
                    @include('kitchen.partials.order-card', ['order' => $order, 'status' => 'preparing'])
                @endforeach
            </div>
        </div>

        {{-- Ready Orders --}}
        <div class="bg-green-50 rounded-lg p-4">
            <h2 class="text-lg font-semibold text-green-800 mb-4 flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Ready ({{ $readyOrders->count() }})
            </h2>
            <div id="ready-orders" class="space-y-4">
                @foreach($readyOrders as $order)
                    @include('kitchen.partials.order-card', ['order' => $order, 'status' => 'ready'])
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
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

    channel.bind('pusher:subscription_succeeded', function() {
        console.log('Successfully subscribed to orders channel');
    });

    channel.bind('pusher:subscription_error', function(err) {
        console.error('Subscription error:', err);
    });

    channel.bind('order.submitted', function(data) {
        console.log('New order received:', data);
        addOrderToBoard(data, 'pending');
        playNotificationSound();
    });

    channel.bind('order.status_changed', function(data) {
        console.log('Status changed:', data);
        moveOrderToColumn(data.order_id, data.new_status);
    });

    pusher.connection.bind('connected', function() {
        console.log('Pusher connected');
    });

    pusher.connection.bind('error', function(err) {
        console.error('Pusher connection error:', err);
    });

    function addOrderToBoard(data, status) {
        const orderHtml = `
            <div id="order-${data.order_id}" class="bg-white rounded-lg shadow p-4 border-l-4 ${status === 'pending' ? 'border-yellow-400' : status === 'preparing' ? 'border-blue-400' : 'border-green-400'}">
                <div class="flex justify-between items-start mb-2">
                    <div>
                        <span class="font-bold text-lg">${data.order_number}</span>
                        <span class="text-sm text-gray-500 ml-2">Table ${data.table_number}</span>
                    </div>
                    <span class="text-xs text-gray-400">${data.submitted_at}</span>
                </div>
                <ul class="space-y-1 mb-3">
                    ${data.items.map(item => `
                        <li class="flex justify-between text-sm">
                            <span>${item.quantity}x ${item.name}</span>
                        </li>
                        ${item.special_instructions ? `<li class="text-xs text-orange-600 ml-4">Note: ${item.special_instructions}</li>` : ''}
                    `).join('')}
                </ul>
                ${data.notes ? `<p class="text-xs text-gray-500 mb-3">Order note: ${data.notes}</p>` : ''}
                <div class="flex space-x-2">
                    ${status === 'pending' ? `<button onclick="startPreparing(${data.order_id})" class="flex-1 bg-blue-600 text-white py-1 px-2 rounded text-sm hover:bg-blue-700">Start Preparing</button>` : ''}
                    ${status === 'preparing' ? `<button onclick="markReady(${data.order_id})" class="flex-1 bg-green-600 text-white py-1 px-2 rounded text-sm hover:bg-green-700">Mark Ready</button>` : ''}
                    ${status === 'ready' ? `<button onclick="markCompleted(${data.order_id})" class="flex-1 bg-gray-600 text-white py-1 px-2 rounded text-sm hover:bg-gray-700">Complete</button>` : ''}
                </div>
            </div>
        `;

        const container = document.getElementById(status + '-orders');
        if (container) {
            container.insertAdjacentHTML('afterbegin', orderHtml);
        }
    }

    function moveOrderToColumn(orderId, newStatus) {
        const orderEl = document.getElementById('order-' + orderId);
        if (orderEl) {
            orderEl.remove();
        }

        fetch('/api/kitchen/orders')
            .then(res => res.json())
            .then(data => {
                const order = data.orders.find(o => o.id === orderId);
                if (order) {
                    addOrderToBoard(order, newStatus);
                }
            });
    }

    function playNotificationSound() {
        const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmwhBTGH0fPTgjMGHm7A7+OZSA0PVqzn77BdGAg+lunxy3QmBjF+zPLaizsIHGu98+OZSA0PVqzn77BdGAg+lunxy3QmBjF+zPLaizsIHGu98+OZSA0PVqzn77BdGAg+');
        audio.volume = 0.3;
        audio.play().catch(() => {});
    }

    setInterval(function() {
        location.reload();
    }, 15000);
});

function startPreparing(orderId) {
    fetch(`/kitchen/orders/${orderId}/start`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
            'Accept': 'application/json',
        }
    }).then(() => location.reload());
}

function markReady(orderId) {
    fetch(`/kitchen/orders/${orderId}/ready`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
            'Accept': 'application/json',
        }
    }).then(() => location.reload());
}

function markCompleted(orderId) {
    fetch(`/kitchen/orders/${orderId}/complete`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
            'Accept': 'application/json',
        }
    }).then(() => location.reload());
}
</script>
@endpush
