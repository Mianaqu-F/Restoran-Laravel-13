<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\TableStatus;
use App\Events\StaffBoardUpdated;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'code',
        'dining_table_id',
        'bill_id', 'type',
        'status',
        'customer_name',
        'customer_phone',
        'notes',
        'subtotal',
        'discount',
        'total',
        'promo_code_id',
        'promo_code',
    ];

    protected $casts = [
        'type' => OrderType::class,
        'status' => OrderStatus::class,
        'subtotal' => 'integer',
        'discount' => 'integer',
        'total' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->code ??= 'ORD-' . now()->format('ymd') . '-' . Str::upper(Str::random(4));
        });

        static::saved(fn () => StaffBoardUpdated::notify());
    }

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class);
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function nextStatus(): ?OrderStatus
    {
        return match ($this->status) {
            OrderStatus::Received => OrderStatus::Preparing,
            OrderStatus::Preparing => OrderStatus::Ready,
            OrderStatus::Ready => OrderStatus::Served,
            default => null,
        };
    }

    public function advance(): void
    {
        $next = $this->nextStatus();

        if (! $next) {
            return;
        }

        $this->items()->get()
            ->filter(fn (OrderItem $item) => $item->status->rank() < $next->rank())
            ->each(function (OrderItem $item) {
                $item->setRelation('order', $this);
                $item->advance();
            });

        $this->syncStatusFromItems();
    }

    public function syncStatusFromItems(): void
    {
        $this->refresh();

        if (in_array($this->status, [OrderStatus::Cancelled, OrderStatus::Completed], true)) {
            return;
        }

        $laggard = $this->items()->get()
            ->pluck('status')
            ->sortBy(fn (OrderStatus $status) => $status->rank())
            ->first();

        if (! $laggard) {
            return;
        }

        if ($laggard !== $this->status) {
            $this->update(['status' => $laggard]);
        }

        $this->completeIfFinished();
    }

    public function cancel(): void
    {
        if ($this->status === OrderStatus::Cancelled) {
            return;
        }

        $this->update(['status' => OrderStatus::Cancelled]);

        if ($this->promo_code_id) {
            PromoCode::query()
                ->whereKey($this->promo_code_id)
                ->where('used_count', '>', 0)
                ->decrement('used_count');
        }

        /** @var Bill|null $bill */
        $bill = $this->bill()->first();
        $bill?->recalculate();

        $table = $this->diningTable;

        if ($table
            && $table->status === TableStatus::Occupied
            && ! $table->orders()->where('status', '!=', OrderStatus::Cancelled->value)->exists()) {
            $table->markAvailable();
        }
    }

    public function completeIfFinished(): void
    {
        if ($this->status !== OrderStatus::Served) {
            return;
        }

        /** @var Bill|null $bill */
        $bill = $this->bill()->first();

        if ($bill?->isPaid()) {
            $this->update(['status' => OrderStatus::Completed]);
        }
    }
}
