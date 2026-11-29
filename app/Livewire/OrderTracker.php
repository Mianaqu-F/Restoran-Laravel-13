<?php

namespace App\Livewire;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\TableStatus;
use App\Models\Bill;
use App\Models\DiningTable;
use App\Models\Order;
use Livewire\Attributes\On;
use Livewire\Component;

class OrderTracker extends Component
{
    public int $tableId;

    public bool $open = false;

    public function mount(int $table, bool $open = false): void
    {
        $this->tableId = $table;
        $this->open = $open;
    }

    #[On('order-placed')]
    public function refreshOrders(): void
    {
        //
    }

    public function render()
    {
        $table = DiningTable::find($this->tableId);

        $orders = collect();
        $unpaidBill = null;

        if ($table && $table->status === TableStatus::Occupied) {
            $since = $table->occupied_at ?? now()->subHours(12);

            $orders = Order::query()
                ->where('dining_table_id', $this->tableId)
                ->where('created_at', '>=', $since)
                ->where('status', '!=', OrderStatus::Cancelled->value)
                ->with(['items.menuItem.category', 'bill'])
                ->orderBy('id')
                ->get();

            $unpaidBill = Bill::query()
                ->where('dining_table_id', $this->tableId)
                ->where('payment_status', PaymentStatus::Unpaid->value)
                ->where('created_at', '>=', $since)
                ->latest('id')
                ->first();
        }

        return view('livewire.order-tracker', [
            'orders' => $orders,
            'unpaidBill' => $unpaidBill,
        ]);
    }
}
