<?php

namespace App\Http\Controllers;

use App\Events\OrderStatusChanged;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class KitchenDisplayController extends Controller
{
    public function index()
    {
        $pendingOrders = Order::with(['items.menuItem', 'table', 'creator'])
            ->whereIn('status', ['pending', 'preparing'])
            ->orderBy('created_at', 'asc')
            ->get();

        $readyOrders = Order::with(['items.menuItem', 'table', 'creator'])
            ->where('status', 'ready')
            ->orderBy('updated_at', 'desc')
            ->take(5)
            ->get();

        $completedToday = Order::where('status', 'completed')
            ->whereDate('created_at', today())
            ->count();

        return view('kitchen.display', compact('pendingOrders', 'readyOrders', 'completedToday'));
    }

    public function startPreparing(Order $order)
    {
        if (!$order->isPending()) {
            return back()->with('error', 'Order cannot be started.');
        }

        $oldStatus = $order->status;
        $order->update(['status' => 'preparing']);

        event(new OrderStatusChanged($order, $oldStatus, 'preparing'));

        return back()->with('success', 'Order ' . $order->order_number . ' is now being prepared.');
    }

    public function markReady(Order $order)
    {
        if (!$order->isPreparing()) {
            return back()->with('error', 'Order is not being prepared.');
        }

        $oldStatus = $order->status;
        $order->update(['status' => 'ready']);

        event(new OrderStatusChanged($order, $oldStatus, 'ready'));

        return back()->with('success', 'Order ' . $order->order_number . ' is ready for serving!');
    }

    public function markCompleted(Order $order)
    {
        if (!$order->isReady()) {
            return back()->with('error', 'Order is not ready.');
        }

        $oldStatus = $order->status;
        $order->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        if ($order->table) {
            $order->table->update(['is_occupied' => false]);
        }

        event(new OrderStatusChanged($order, $oldStatus, 'completed'));

        return back()->with('success', 'Order ' . $order->order_number . ' completed!');
    }
}
