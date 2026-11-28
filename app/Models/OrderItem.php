<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Events\StaffBoardUpdated;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'menu_item_id',
        'name',
        'price',
        'quantity',
        'note',
        'subtotal',
        'status',
        'preparing_at',
        'ready_at',
        'served_at',
    ];

    protected $casts = [
        'price' => 'integer',
        'quantity' => 'integer',
        'subtotal' => 'integer',
        'status' => OrderStatus::class,
        'preparing_at' => 'datetime',
        'ready_at' => 'datetime',
        'served_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updated(fn () => StaffBoardUpdated::notify());
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class)->withTrashed();
    }

    public function advance(): void
    {
        $next = $this->status->next();

        if (! $next) {
            return;
        }

        if (in_array($this->order->status, [OrderStatus::Cancelled, OrderStatus::Completed], true)) {
            return;
        }

        $stamp = match ($next) {
            OrderStatus::Preparing => 'preparing_at',
            OrderStatus::Ready => 'ready_at',
            OrderStatus::Served => 'served_at',
            default => null,
        };

        $this->update(array_filter([
            'status' => $next,
            $stamp => $stamp ? now() : null,
        ]));
    }
}
