<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\StaffBoardUpdated;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class Bill extends Model
{
    protected $fillable = [
        'code',
        'dining_table_id',
        'payment_status',
        'payment_method',
        'paid_at', 'total',
        'amount_received',
        'payment_reference',
        'midtrans_order_id',
        'qris_string',
        'qris_amount',
        'qris_expires_at',
    ];

    protected $casts = [
        'payment_status' => PaymentStatus::class,
        'payment_method' => PaymentMethod::class,
        'paid_at' => 'datetime',
        'total' => 'integer',
        'amount_received' => 'integer',
        'qris_amount' => 'integer',
        'qris_expires_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Bill $bill) {
            $bill->code ??= 'BIL-' . now()->format('ymd') . '-' . Str::upper(Str::random(4));
        });

        static::saved(fn () => StaffBoardUpdated::notify());
    }

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->orderBy('id');
    }

    public static function openFor(DiningTable $table): self
    {
        $bill = static::query()
            ->where('dining_table_id', $table->id)
            ->where('payment_status', PaymentStatus::Unpaid->value)
            ->where('created_at', '>=', now()->subHours(12))
            ->lockForUpdate()
            ->first();

        return $bill ?? static::create(['dining_table_id' => $table->id]);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === PaymentStatus::Paid;
    }

    public function recalculate(): void
    {
        $this->update([
            'total' => (int) $this->orders()
                ->where('status', '!=', OrderStatus::Cancelled->value)
                ->sum('total'),
        ]);
    }

    public function markPaid(
        PaymentMethod $method,
        ?int $amountReceived = null,
        ?string $reference = null,
    ): bool {
        $paid = DB::transaction(function () use ($method, $amountReceived, $reference) {
            $locked = static::query()->whereKey($this->getKey())->lockForUpdate()->first();

            if (! $locked || $locked->isPaid()) {
                return false;
            }

            $locked->recalculate();

            $locked->update([
                'payment_status' => PaymentStatus::Paid,
                'payment_method' => $method,
                'paid_at' => now(),
                'amount_received' => $method === PaymentMethod::Cash ? $amountReceived : $locked->total,
                'payment_reference' => $reference,
            ]);

            return true;
        });

        $this->refresh();

        if ($paid) {
            foreach ($this->orders()->get() as $order) {
                $order->completeIfFinished();
            }
        }

        return $paid;
    }

    public function getChangeAmountAttribute(): int
    {
        if ($this->payment_method !== PaymentMethod::Cash) {
            return 0;
        }

        return max(0, (int) $this->amount_received - $this->total);
    }

    public function progress(): OrderStatus
    {
        $urutan = [
            OrderStatus::Received,
            OrderStatus::Preparing,
            OrderStatus::Ready,
            OrderStatus::Served,
            OrderStatus::Completed,
        ];

        $aktif = $this->orders->filter(fn ($o) => $o->status !== OrderStatus::Cancelled);

        if ($aktif->isEmpty()) {
            return OrderStatus::Cancelled;
        }

        return $aktif
            ->sortBy(fn ($o) => array_search($o->status, $urutan, true))
            ->first()
            ->status;
    }

    public function activeOrders(): HasMany
    {
        return $this->hasMany(Order::class)
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->orderBy('id');
    }

    public function discountTotal(): int
    {
        return (int) $this->orders()
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->sum('discount');
    }

    public function promoCodesUsed(): string
    {
        return $this->orders()
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->whereNotNull('promo_code')
            ->pluck('promo_code')
            ->unique()
            ->implode(', ');
    }

    public function review(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Review::class);
    }

}
