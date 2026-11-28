<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;

class StockService
{
    public static function adjust(
        MenuItem $item,
        int $delta,
        string $type,
        ?string $note = null,
        ?Order $order = null,
    ): void {
        /** @var MenuItem|null $locked */
        $locked = MenuItem::query()->whereKey($item->id)->lockForUpdate()->first();

        if (! $locked || ! $locked->track_stock) {
            return;
        }

        $before = $locked->stock;
        $after = max(0, $before + $delta);

        $locked->stock = $after;

        if ($after === 0) {
            $locked->is_available = false;
        } elseif ($before === 0) {
            $locked->is_available = true;
        }

        $locked->save();

        StockMovement::create([
            'menu_item_id' => $locked->id,
            'type' => $type,
            'quantity' => $after - $before,
            'stock_after' => $after,
            'order_id' => $order?->id,
            'user_id' => Auth::id(),
            'note' => $note,
        ]);

            StockAlert::check($locked, (int) $before);   // <- tambahkan ini
    }

    public static function restoreOrder(Order $order): void
    {
        $order->loadMissing('items');

        foreach ($order->items as $line) {
            if ($line->menu_item_id && $menuItem = MenuItem::find($line->menu_item_id)) {
                self::adjust($menuItem, $line->quantity, 'cancel', 'Pesanan ' . $order->code . ' dibatalkan', $order);
            }
        }
    }
}
