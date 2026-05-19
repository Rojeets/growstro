<?php

namespace App\Http\Controllers;

use App\Events\OrderStatusChanged;
use App\Events\OrderSubmitted;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::with(['table', 'items.menuItem', 'creator', 'payment'])
            ->latest()
            ->paginate(20);

        return view('orders.index', compact('orders'));
    }

    public function create()
    {
        $tables = Table::where('is_occupied', false)->get();
        $menuCategories = MenuItem::with('category')
            ->where('is_available', true)
            ->get()
            ->groupBy('menu_category_id');

        return view('orders.create', compact('tables', 'menuCategories'));
    }

    public function store(Request $request)
    {
        $itemsData = $request->input('items');
        if (is_string($itemsData)) {
            $itemsData = json_decode($itemsData, true) ?? [];
        }

        $validated = $request->validate([
            'table_id' => 'required|exists:tables,id',
            'items' => 'present',
            'notes' => 'nullable|string',
        ]);

        if (empty($itemsData)) {
            return back()->withErrors(['items' => 'Please add at least one item.'])->withInput();
        }

        $order = DB::transaction(function () use ($validated, $itemsData) {
            $lastOrder = Order::latest()->first();
            $orderNumber = 'ORD-' . str_pad(($lastOrder ? (int) substr($lastOrder->order_number, -4) : 0) + 1, 4, '0', STR_PAD_LEFT);

            $order = Order::create([
                'table_id' => $validated['table_id'],
                'order_number' => $orderNumber,
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $totalAmount = 0;

            foreach ($itemsData as $itemData) {
                $menuItem = MenuItem::findOrFail($itemData['menu_item_id']);

                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'menu_item_id' => $menuItem->id,
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $menuItem->price,
                    'total_price' => $menuItem->price * $itemData['quantity'],
                    'special_instructions' => $itemData['special_instructions'] ?? null,
                    'status' => 'pending',
                ]);

                $totalAmount += $orderItem->total_price;
            }

            $taxAmount = $totalAmount * 0.13;
            $grandTotal = $totalAmount + $taxAmount;

            $order->update([
                'total_amount' => $totalAmount,
                'tax_amount' => $taxAmount,
                'grand_total' => $grandTotal,
            ]);

            Table::where('id', $validated['table_id'])->update(['is_occupied' => true]);

            return $order->load(['items.menuItem', 'table', 'creator']);
        });

        event(new OrderSubmitted($order));

        return redirect()->route('orders.show', $order)
            ->with('success', 'Order ' . $order->order_number . ' created successfully!');
    }

    public function show(Order $order)
    {
        $order->load(['items.menuItem', 'table', 'creator', 'payment']);

        return view('orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,preparing,ready,completed,cancelled',
        ]);

        $oldStatus = $order->status;

        $order->update(['status' => $validated['status']]);

        if ($validated['status'] === 'completed') {
            $order->update(['completed_at' => now()]);

            if ($order->table) {
                $order->table->update(['is_occupied' => false]);
            }
        }

        event(new OrderStatusChanged($order, $oldStatus, $validated['status']));

        return back()->with('success', 'Order status updated to ' . $validated['status']);
    }
}
