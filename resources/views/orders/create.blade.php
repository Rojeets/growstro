@extends('layouts.app')

@section('title', 'New Order')

@section('content')
<div class="px-4 py-6 sm:px-0">
    <h1 class="text-2xl font-bold text-gray-900 mb-6">New Order</h1>

    <form action="{{ route('orders.store') }}" method="POST" id="order-form">
        @csrf
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-1">
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Order Details</h3>

                    <div class="space-y-4">
                        <div>
                            <label for="table_id" class="block text-sm font-medium text-gray-700">Table</label>
                            <select id="table_id" name="table_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                <option value="">Select a table</option>
                                @foreach($tables as $table)
                                    <option value="{{ $table->id }}">{{ $table->table_number }} (Capacity: {{ $table->capacity }})</option>
                                @endforeach
                            </select>
                            @error('table_id')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="notes" class="block text-sm font-medium text-gray-700">Notes</label>
                            <textarea id="notes" name="notes" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="Any special instructions for this order..."></textarea>
                        </div>
                    </div>

                    <div class="mt-6 pt-6 border-t">
                        <div class="flex justify-between text-sm mb-2">
                            <span>Subtotal</span>
                            <span id="subtotal">NPR 0.00</span>
                        </div>
                        <div class="flex justify-between text-sm mb-2">
                            <span>Tax (13%)</span>
                            <span id="tax">NPR 0.00</span>
                        </div>
                        <div class="flex justify-between text-lg font-bold border-t pt-2">
                            <span>Total</span>
                            <span id="grand-total">NPR 0.00</span>
                        </div>
                    </div>

                    <button type="submit" class="mt-6 w-full bg-indigo-600 text-white py-2 px-4 rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        Submit Order
                    </button>
                </div>
            </div>

            <div class="lg:col-span-2">
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Menu Items</h3>

                    <div id="cart-items" class="space-y-2 mb-4">
                        <p class="text-gray-500 text-sm text-center py-8">Click menu items below to add them to the order</p>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                        @foreach($menuCategories as $categoryId => $items)
                            @php
                                $category = $items->first()?->category;
                            @endphp
                            @if($category)
                                <div class="col-span-full mt-4 mb-2">
                                    <h4 class="text-md font-semibold text-gray-700 border-b pb-1">{{ $category->name }}</h4>
                                </div>
                                @foreach($items as $item)
                                    <button type="button"
                                        onclick="addToCart({{ $item->id }}, '{{ $item->name }}', {{ $item->price }})"
                                        class="bg-gray-50 hover:bg-indigo-50 border border-gray-200 rounded-lg p-3 text-left transition-colors">
                                        <div class="font-medium text-sm text-gray-900">{{ $item->name }}</div>
                                        <div class="text-indigo-600 font-semibold">NPR {{ number_format($item->price, 2) }}</div>
                                        @if($item->is_veg)
                                            <span class="text-xs text-green-600">Veg</span>
                                        @endif
                                    </button>
                                @endforeach
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<input type="hidden" name="items" id="cart-data">
@endsection

@push('scripts')
<script>
let cart = [];

function addToCart(id, name, price) {
    const existing = cart.find(item => item.menu_item_id === id);
    if (existing) {
        existing.quantity++;
    } else {
        cart.push({ menu_item_id: id, name, quantity: 1, unit_price: price });
    }
    renderCart();
}

function updateQuantity(id, delta) {
    const item = cart.find(i => i.menu_item_id === id);
    if (item) {
        item.quantity += delta;
        if (item.quantity <= 0) {
            cart = cart.filter(i => i.menu_item_id !== id);
        }
        renderCart();
    }
}

function renderCart() {
    const container = document.getElementById('cart-items');
    if (cart.length === 0) {
        container.innerHTML = '<p class="text-gray-500 text-sm text-center py-8">Click menu items below to add them to the order</p>';
    } else {
        container.innerHTML = cart.map(item => `
            <div class="flex items-center justify-between bg-gray-50 rounded-lg p-3">
                <div class="flex-1">
                    <div class="font-medium text-sm">${item.name}</div>
                    <div class="text-xs text-gray-500">NPR ${item.unit_price.toFixed(2)} each</div>
                </div>
                <div class="flex items-center space-x-2">
                    <button onclick="updateQuantity(${item.menu_item_id}, -1)" class="w-8 h-8 rounded-full bg-gray-200 hover:bg-gray-300 flex items-center justify-center">-</button>
                    <span class="w-8 text-center font-medium">${item.quantity}</span>
                    <button onclick="updateQuantity(${item.menu_item_id}, 1)" class="w-8 h-8 rounded-full bg-gray-200 hover:bg-gray-300 flex items-center justify-center">+</button>
                </div>
                <div class="ml-4 font-medium">NPR ${(item.unit_price * item.quantity).toFixed(2)}</div>
            </div>
        `).join('');
    }
    updateTotals();
}

function updateTotals() {
    const subtotal = cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
    const tax = subtotal * 0.13;
    const total = subtotal + tax;

    document.getElementById('subtotal').textContent = 'NPR ' + subtotal.toFixed(2);
    document.getElementById('tax').textContent = 'NPR ' + tax.toFixed(2);
    document.getElementById('grand-total').textContent = 'NPR ' + total.toFixed(2);

    const cartData = document.getElementById('cart-data');
    cartData.value = JSON.stringify(cart.map(item => ({
        menu_item_id: item.menu_item_id,
        quantity: item.quantity
    })));
}

document.getElementById('order-form').addEventListener('submit', function(e) {
    if (cart.length === 0) {
        e.preventDefault();
        alert('Please add at least one item to the order.');
        return;
    }

    const cartData = document.getElementById('cart-data');
    const itemsInput = document.createElement('input');
    itemsInput.type = 'hidden';
    itemsInput.name = 'items';
    itemsInput.value = JSON.stringify(cart);
    this.appendChild(itemsInput);
});
</script>
@endpush
