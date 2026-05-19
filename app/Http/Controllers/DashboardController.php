<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Table;

class DashboardController extends Controller
{
    public function index()
    {
        $todayStats = [
            'total_orders' => Order::whereDate('created_at', today())->count(),
            'pending_orders' => Order::where('status', 'pending')->count(),
            'preparing_orders' => Order::where('status', 'preparing')->count(),
            'completed_orders' => Order::where('status', 'completed')->whereDate('created_at', today())->count(),
            'today_revenue' => Order::where('status', 'completed')->whereDate('created_at', today())->sum('grand_total'),
        ];

        $recentOrders = Order::with(['table', 'items.menuItem', 'creator'])
            ->latest()
            ->take(10)
            ->get();

        $availableTables = Table::where('is_occupied', false)->count();
        $occupiedTables = Table::where('is_occupied', true)->count();

        return view('dashboard', compact(
            'todayStats',
            'recentOrders',
            'availableTables',
            'occupiedTables'
        ));
    }
}
