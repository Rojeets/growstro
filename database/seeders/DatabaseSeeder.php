<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\MenuCategory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Table;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Owner',
            'email' => 'owner@demo.test',
            'password' => Hash::make('password'),
            'role' => 'owner',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Waiter One',
            'email' => 'waiter1@demo.test',
            'password' => Hash::make('password'),
            'role' => 'waiter',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Kitchen Staff',
            'email' => 'kitchen@demo.test',
            'password' => Hash::make('password'),
            'role' => 'kitchen',
            'is_active' => true,
        ]);

        $categories = [
            ['name' => 'Appetizers', 'sort_order' => 1],
            ['name' => 'Main Course', 'sort_order' => 2],
            ['name' => 'Beverages', 'sort_order' => 3],
            ['name' => 'Desserts', 'sort_order' => 4],
        ];

        foreach ($categories as $cat) {
            $category = MenuCategory::create($cat);

            $items = $this->getDemoItems($cat['name']);
            foreach ($items as $item) {
                MenuItem::create(array_merge($item, ['menu_category_id' => $category->id]));
            }
        }

        for ($i = 1; $i <= 12; $i++) {
            Table::create([
                'table_number' => 'T-' . str_pad($i, 2, '0', STR_PAD_LEFT),
                'capacity' => rand(2, 8),
                'location' => $i <= 6 ? 'Indoor' : 'Outdoor',
            ]);
        }

        $this->createDemoOrders();
    }

    private function getDemoItems(string $category): array
    {
        return match ($category) {
            'Appetizers' => [
                ['name' => 'Spring Rolls', 'price' => 250, 'is_veg' => true, 'prep_time_minutes' => 10],
                ['name' => 'Chicken Wings', 'price' => 350, 'is_veg' => false, 'prep_time_minutes' => 15],
                ['name' => 'Garlic Bread', 'price' => 180, 'is_veg' => true, 'prep_time_minutes' => 8],
            ],
            'Main Course' => [
                ['name' => 'Dal Bhat', 'price' => 350, 'is_veg' => true, 'prep_time_minutes' => 20],
                ['name' => 'Chicken Curry', 'price' => 450, 'is_veg' => false, 'prep_time_minutes' => 25],
                ['name' => 'Momo (Steam)', 'price' => 280, 'is_veg' => false, 'prep_time_minutes' => 15],
                ['name' => 'Veg Fried Rice', 'price' => 300, 'is_veg' => true, 'prep_time_minutes' => 12],
                ['name' => 'Grilled Fish', 'price' => 550, 'is_veg' => false, 'prep_time_minutes' => 30],
            ],
            'Beverages' => [
                ['name' => 'Masala Chiya', 'price' => 80, 'is_veg' => true, 'prep_time_minutes' => 5],
                ['name' => 'Fresh Juice', 'price' => 150, 'is_veg' => true, 'prep_time_minutes' => 5],
                ['name' => 'Lassi', 'price' => 120, 'is_veg' => true, 'prep_time_minutes' => 5],
            ],
            'Desserts' => [
                ['name' => 'Gulab Jamun', 'price' => 150, 'is_veg' => true, 'prep_time_minutes' => 5],
                ['name' => 'Ice Cream', 'price' => 200, 'is_veg' => true, 'prep_time_minutes' => 2],
            ],
            default => [],
        };
    }

    private function createDemoOrders(): void
    {
        $tables = Table::all();
        $menuItems = MenuItem::all();
        $waiter = User::where('role', 'waiter')->first();

        if (!$waiter || $tables->isEmpty() || $menuItems->isEmpty()) {
            return;
        }

        $statuses = ['pending', 'preparing', 'ready', 'completed'];

        for ($i = 0; $i < 5; $i++) {
            $table = $tables->random();
            $status = $statuses[$i % 4];

            $orderNumber = 'ORD-' . str_pad($i + 1, 4, '0', STR_PAD_LEFT);

            $order = Order::create([
                'table_id' => $table->id,
                'order_number' => $orderNumber,
                'status' => $status,
                'notes' => $i === 0 ? 'Customer is allergic to peanuts' : null,
                'created_by' => $waiter->id,
                'completed_at' => $status === 'completed' ? now() : null,
            ]);

            $itemCount = rand(2, 4);
            $totalAmount = 0;

            $selectedItems = $menuItems->random(min($itemCount, $menuItems->count()));

            foreach ($selectedItems as $menuItem) {
                $quantity = rand(1, 3);
                $totalPrice = $menuItem->price * $quantity;

                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_item_id' => $menuItem->id,
                    'quantity' => $quantity,
                    'unit_price' => $menuItem->price,
                    'total_price' => $totalPrice,
                    'special_instructions' => rand(0, 3) === 0 ? 'Extra spicy please' : null,
                    'status' => $status,
                ]);

                $totalAmount += $totalPrice;
            }

            $taxAmount = $totalAmount * 0.13;
            $grandTotal = $totalAmount + $taxAmount;

            $order->update([
                'total_amount' => $totalAmount,
                'tax_amount' => $taxAmount,
                'grand_total' => $grandTotal,
            ]);

            if ($status !== 'pending') {
                $table->update(['is_occupied' => true]);
            }
        }
    }
}
