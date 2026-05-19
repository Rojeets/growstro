<div id="order-{{ $order->id }}" class="bg-white rounded-lg shadow p-4 border-l-4
    @if($status === 'pending') border-yellow-400
    @elseif($status === 'preparing') border-blue-400
    @else border-green-400
    @endif">
    <div class="flex justify-between items-start mb-2">
        <div>
            <span class="font-bold text-lg">{{ $order->order_number }}</span>
            <span class="text-sm text-gray-500 ml-2">Table {{ $order->table?->table_number }}</span>
        </div>
        <span class="text-xs text-gray-400">{{ $order->created_at->diffForHumans() }}</span>
    </div>
    <ul class="space-y-1 mb-3">
        @foreach($order->items as $item)
            <li class="flex justify-between text-sm">
                <span>{{ $item->quantity }}x {{ $item->menuItem->name }}</span>
            </li>
            @if($item->special_instructions)
                <li class="text-xs text-orange-600 ml-4">Note: {{ $item->special_instructions }}</li>
            @endif
        @endforeach
    </ul>
    @if($order->notes)
        <p class="text-xs text-gray-500 mb-3">Order note: {{ $order->notes }}</p>
    @endif
    <div class="flex space-x-2">
        @if($status === 'pending')
            <form action="{{ route('kitchen.start', $order) }}" method="POST" class="flex-1">
                @csrf
                <button type="submit" class="w-full bg-blue-600 text-white py-1 px-2 rounded text-sm hover:bg-blue-700">Start Preparing</button>
            </form>
        @elseif($status === 'preparing')
            <form action="{{ route('kitchen.ready', $order) }}" method="POST" class="flex-1">
                @csrf
                <button type="submit" class="w-full bg-green-600 text-white py-1 px-2 rounded text-sm hover:bg-green-700">Mark Ready</button>
            </form>
        @elseif($status === 'ready')
            <form action="{{ route('kitchen.complete', $order) }}" method="POST" class="flex-1">
                @csrf
                <button type="submit" class="w-full bg-gray-600 text-white py-1 px-2 rounded text-sm hover:bg-gray-700">Complete</button>
            </form>
        @endif
    </div>
</div>
