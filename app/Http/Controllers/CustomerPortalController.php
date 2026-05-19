<?php

namespace App\Http\Controllers;

use App\Events\OrderSubmitted;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerPortalController extends Controller
{
    public function menu()
    {
        $menuCategories = MenuItem::with('category')
            ->where('is_available', true)
            ->get()
            ->groupBy('category.name');

        $tables = Table::where('is_occupied', false)
            ->orderBy('table_number')
            ->get();

        return view('customer.menu', compact('menuCategories', 'tables'));
    }

    public function placeOrder(Request $request)
    {
        $validated = $request->validate([
            'table_id' => 'required|exists:tables,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'items' => 'required|array|min:1',
            'items.*.menu_item_id' => 'required|exists:menu_items,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.special_instructions' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $table = Table::where('id', $validated['table_id'])->first();

        if (!$table || $table->is_occupied) {
            return back()->with('error', 'Selected table is not available.');
        }

        $order = DB::transaction(function () use ($validated) {
            $lastOrder = Order::latest()->first();
            $orderNumber = 'ORD-' . str_pad(($lastOrder ? (int) substr($lastOrder->order_number, -4) : 0) + 1, 4, '0', STR_PAD_LEFT);

            $order = Order::create([
                'table_id' => $validated['table_id'],
                'order_number' => $orderNumber,
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
                'created_by' => null,
            ]);

            $totalAmount = 0;

            foreach ($validated['items'] as $itemData) {
                $menuItem = MenuItem::where('id', $itemData['menu_item_id'])
                    ->where('is_available', true)
                    ->first();

                if (!$menuItem) {
                    continue;
                }

                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_item_id' => $menuItem->id,
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $menuItem->price,
                    'total_price' => $menuItem->price * $itemData['quantity'],
                    'special_instructions' => $itemData['special_instructions'] ?? null,
                    'status' => 'pending',
                ]);

                $totalAmount += $menuItem->price * $itemData['quantity'];
            }

            $taxAmount = $totalAmount * 0.13;
            $grandTotal = $totalAmount + $taxAmount;

            $order->update([
                'total_amount' => $totalAmount,
                'tax_amount' => $taxAmount,
                'grand_total' => $grandTotal,
            ]);

            Table::where('id', $validated['table_id'])->update(['is_occupied' => true]);

            return $order->load(['items.menuItem', 'table']);
        });

        event(new OrderSubmitted($order));

        return redirect()->route('customer.track', $order)
            ->with('success', 'Order ' . $order->order_number . ' placed successfully!');
    }

    public function track(Order $order)
    {
        $order->load(['items.menuItem', 'table']);

        return view('customer.track', compact('order'));
    }

    public function trackApi(Order $order)
    {
        $order->load(['items.menuItem', 'table']);

        return response()->json([
            'order_number' => $order->order_number,
            'status' => $order->status,
            'table_number' => $order->table?->table_number,
            'grand_total' => $order->grand_total,
            'items' => $order->items->map(function ($item) {
                return [
                    'name' => $item->menuItem->name,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'total_price' => $item->total_price,
                    'special_instructions' => $item->special_instructions,
                ];
            }),
            'updated_at' => $order->updated_at->diffForHumans(),
        ]);
    }
}
