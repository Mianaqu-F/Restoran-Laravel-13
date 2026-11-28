<?php

namespace App\Models;

use App\Enums\TableLocation;
use App\Enums\TableStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use App\Enums\OrderStatus;
use App\Events\StaffBoardUpdated;
use App\Enums\ReservationStatus;

class DiningTable extends Model
{
    protected $fillable =
    [
        'number',
        'capacity',
        'location',
        'status',
        'qr_token',
        'is_active',
        'occupied_at',
    ];

    protected $casts = [
        'location' => TableLocation::class,
        'status' => TableStatus::class,
        'is_active' => 'boolean',
        'occupied_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (DiningTable $table) {
            $table->qr_token ??= (string) Str::uuid();
        });
        static::saved(fn () => StaffBoardUpdated::notify());
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function markReserved(): void
    {
        $this->update(['status' => TableStatus::Reserved]);
    }

    public function markOccupied(): void
    {
        if (in_array($this->status, [TableStatus::Available, TableStatus::Reserved, TableStatus::Cleaning], true)) {
            $this->update([
                'status' => TableStatus::Occupied,
                'occupied_at' => now(),
            ]);
        }
    }

    public function markCleaning(): void
    {
        if ($this->status === TableStatus::Occupied) {
            $this->update(['status' => TableStatus::Cleaning]);
        }
    }

    public function markAvailable(): void
    {
        $this->update(['status' => TableStatus::Available]);
    }

    public function hasOpenOrders(): bool
    {
        return $this->orders()
            ->whereNotIn('status', [OrderStatus::Completed->value, OrderStatus::Cancelled->value])
            ->exists();
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function releaseIfNoUpcomingReservation(): void
    {
        if ($this->status !== TableStatus::Reserved) {
            return;
        }

        $hasActive = $this->reservations()
            ->where('status', ReservationStatus::Confirmed->value)
            ->where('reserved_at', '<=', now()->addMinutes(Reservation::HOLD_MINUTES))
            ->where('reserved_at', '>=', now()->subMinutes(Reservation::LATE_GRACE_MINUTES))
            ->exists();

        if (! $hasActive) {
            $this->update(['status' => TableStatus::Available]);
        }
    }

    public function nextReservation(): ?Reservation
    {
        return $this->reservations()
            ->where('status', ReservationStatus::Confirmed->value)
            ->where('reserved_at', '>=', now()->subMinutes(30))
            ->orderBy('reserved_at')
            ->first();
    }

}
