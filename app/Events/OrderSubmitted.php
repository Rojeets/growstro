<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderSubmitted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Order $order
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('orders'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'order.submitted';
    }

    public function broadcastWith(): array
    {
        $this->order->load(['items.menuItem', 'table', 'creator']);

        return [
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'table_number' => $this->order->table?->table_number,
            'total_items' => $this->order->items->count(),
            'items' => $this->order->items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->menuItem->name,
                    'quantity' => $item->quantity,
                    'special_instructions' => $item->special_instructions,
                    'prep_time' => $item->menuItem->prep_time_minutes,
                ];
            }),
            'notes' => $this->order->notes,
            'submitted_at' => $this->order->created_at->toIso8601String(),
            'submitted_by' => $this->order->creator?->name ?? 'Customer',
        ];
    }
}
