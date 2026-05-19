@extends('layouts.customer')

@section('title', 'Menu')

@section('content')
<div class="px-4 py-6 sm:px-0">
    <div class="flex flex-col lg:flex-row gap-6">
        <div class="flex-1">
            <h1 class="text-2xl font-bold text-gray-900 mb-6">Our Menu</h1>

            <form id="order-form" action="{{ route('customer.place-order') }}" method="POST">
                @csrf
                <input type="hidden" name="table_id" id="table-id-input" value="">

                <div class="mb-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="customer_name" class="block text-sm font-medium text-gray-700 mb-1">Your Name</label>
                        <input type="text" name="customer_name" id="customer_name" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                    <div>
                        <label for="customer_phone" class="block text-sm font-medium text-gray-700 mb-1">Phone (optional)</label>
                        <input type="text" name="customer_phone" id="customer_phone"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                </div>

                <div class="mb-6">
                    <label for="table_select" class="block text-sm font-medium text-gray-700 mb-1">Select Table</label>
                    <select name="table_id" id="table_select" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="">-- Choose a table --</option>
                        @foreach($tables as $table)
                            <option value="{{ $table->id }}">Table {{ $table->table_number }} ({{ $table->capacity }} seats)</option>
                        @endforeach
                    </select>
                </div>

                @foreach($menuCategories as $categoryName => $items)
                    <div class="mb-8">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4 pb-2 border-b">{{ $categoryName }}</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach($items as $item)
                                <div class="bg-white rounded-lg shadow p-4 hover:shadow-md transition-shadow">
                                    <div class="flex justify-between items-start mb-2">
                                        <h3 class="font-medium text-gray-900">{{ $item->name }}</h3>
                                        <span class="text-lg font-bold text-indigo-600">Rs. {{ number_format($item->price, 2) }}</span>
                                    </div>
                                    @if($item->description)
                                        <p class="text-sm text-gray-500 mb-3">{{ $item->description }}</p>
                                    @endif
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center space-x-2">
                                            @if($item->is_veg)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">Veg</span>
                                            @endif
                                            @if($item->prep_time_minutes)
                                                <span class="text-xs text-gray-400">{{ $item->prep_time_minutes }} min</span>
                                            @endif
                                        </div>
                                        <div class="flex items-center space-x-2">
                                            <button type="button" onclick="updateQuantity('{{ $item->id }}', -1)"
                                                class="w-8 h-8 rounded-full bg-gray-200 text-gray-600 hover:bg-gray-300 flex items-center justify-center">-</button>
                                            <span id="qty-{{ $item->id }}" class="w-8 text-center font-medium">0</span>
                                            <button type="button" onclick="updateQuantity('{{ $item->id }}', 1)"
                                                class="w-8 h-8 rounded-full bg-indigo-600 text-white hover:bg-indigo-700 flex items-center justify-center">+</button>
                                        </div>
                                    </div>
                                    <input type="hidden" name="items[{{ $item->id }}][menu_item_id]" value="{{ $item->id }}" class="item-menu-id">
                                    <input type="hidden" name="items[{{ $item->id }}][quantity]" value="0" id="qty-input-{{ $item->id }}" class="item-quantity">
                                    <input type="hidden" name="items[{{ $item->id }}][special_instructions]" id="instructions-{{ $item->id }}" value="">
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div class="mb-6">
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Order Notes (optional)</label>
                    <textarea name="notes" id="notes" rows="2"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                        placeholder="Any special requests..."></textarea>
                </div>

                <button type="submit" id="submit-btn" disabled
                    class="w-full bg-indigo-600 text-white py-3 px-4 rounded-md font-medium hover:bg-indigo-700 disabled:bg-gray-400 disabled:cursor-not-allowed transition-colors">
                    Place Order
                </button>
            </form>
        </div>

        <div class="lg:w-80">
            <div class="bg-white rounded-lg shadow p-6 sticky top-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Your Order</h2>
                <div id="cart-items" class="space-y-3 mb-4">
                    <p id="empty-cart" class="text-sm text-gray-500 text-center py-4">No items added yet</p>
                </div>
                <div id="cart-summary" class="border-t pt-4 hidden">
                    <div class="flex justify-between text-sm text-gray-600 mb-2">
                        <span>Subtotal</span>
                        <span id="subtotal">Rs. 0.00</span>
                    </div>
                    <div class="flex justify-between text-sm text-gray-600 mb-2">
                        <span>Tax (13%)</span>
                        <span id="tax">Rs. 0.00</span>
                    </div>
                    <div class="flex justify-between text-lg font-bold text-gray-900 border-t pt-2">
                        <span>Total</span>
                        <span id="grand-total">Rs. 0.00</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const menuItems = @json($menuCategories->flatMap(fn($items) => $items->map(fn($item) => ['id' => $item->id, 'name' => $item->name, 'price' => $item->price])));
const cart = {};

function updateQuantity(itemId, change) {
    const currentQty = cart[itemId]?.quantity || 0;
    const newQty = Math.max(0, currentQty + change);

    if (newQty === 0) {
        delete cart[itemId];
    } else {
        const item = menuItems.find(i => i.id == itemId);
        cart[itemId] = { quantity: newQty, name: item.name, price: item.price };
    }

    document.getElementById('qty-' + itemId).textContent = newQty;
    document.getElementById('qty-input-' + itemId).value = newQty;

    updateCart();
}

function updateCart() {
    const cartContainer = document.getElementById('cart-items');
    const emptyCart = document.getElementById('empty-cart');
    const cartSummary = document.getElementById('cart-summary');
    const submitBtn = document.getElementById('submit-btn');

    const items = Object.entries(cart);

    if (items.length === 0) {
        emptyCart.style.display = 'block';
        cartSummary.classList.add('hidden');
        submitBtn.disabled = true;
        cartContainer.innerHTML = '';
        cartContainer.appendChild(emptyCart);
        return;
    }

    emptyCart.style.display = 'none';
    cartSummary.classList.remove('hidden');
    submitBtn.disabled = false;

    let html = '';
    let subtotal = 0;

    items.forEach(([id, item]) => {
        const itemTotal = item.price * item.quantity;
        subtotal += itemTotal;
        html += `
            <div class="flex justify-between items-center text-sm">
                <div>
                    <span class="font-medium">${item.name}</span>
                    <span class="text-gray-500 ml-1">x${item.quantity}</span>
                </div>
                <span>Rs. ${itemTotal.toFixed(2)}</span>
            </div>
        `;
    });

    cartContainer.innerHTML = html;

    const tax = subtotal * 0.13;
    const grandTotal = subtotal + tax;

    document.getElementById('subtotal').textContent = 'Rs. ' + subtotal.toFixed(2);
    document.getElementById('tax').textContent = 'Rs. ' + tax.toFixed(2);
    document.getElementById('grand-total').textContent = 'Rs. ' + grandTotal.toFixed(2);
}

document.getElementById('table_select').addEventListener('change', function() {
    document.getElementById('table-id-input').value = this.value;
});

document.getElementById('order-form').addEventListener('submit', function(e) {
    const tableId = document.getElementById('table_select').value;
    if (!tableId) {
        e.preventDefault();
        alert('Please select a table');
        return;
    }

    const hasItems = Object.keys(cart).length > 0;
    if (!hasItems) {
        e.preventDefault();
        alert('Please add at least one item');
        return;
    }
});
</script>
@endpush
