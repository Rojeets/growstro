<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class KitchenApiController extends Controller
{
    public function activeOrders()
    {
        $orders = Order::with(['items.menuItem', 'table'])
            ->whereIn('status', ['pending', 'preparing', 'ready'])
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'status' => $order->status,
                    'table_number' => $order->table?->table_number,
                    'items' => $order->items->map(function ($item) {
                        return [
                            'name' => $item->menuItem->name,
                            'quantity' => $item->quantity,
                            'special_instructions' => $item->special_instructions,
                            'status' => $item->status,
                        ];
                    }),
                    'notes' => $order->notes,
                    'created_at' => $order->created_at->diffForHumans(),
                ];
            });

        return response()->json(['orders' => $orders]);
    }
}
