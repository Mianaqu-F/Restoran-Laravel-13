<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use App\Events\StaffBoardUpdated;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

class Reservation extends Model
{
    public const DURATION_MINUTES = 90;

    public const LATE_GRACE_MINUTES = 15;

    public const HOLD_MINUTES = 30;

    protected $fillable = [
        'code',
        'dining_table_id',
        'customer_name',
        'customer_phone',
        'party_size',
        'reserved_at',
        'status',
        'notes',
        'arrived_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReservationStatus::class,
            'reserved_at' => 'datetime',
            'arrived_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Reservation $reservation) {
            $reservation->code ??= 'RSV-' . now()->format('ymd') . '-' . strtoupper(Str::random(4));
        });

        static::saved(fn () => StaffBoardUpdated::notify());
    }

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class);
    }

    public function markArrived(): void
    {
        $this->update([
            'status' => ReservationStatus::Arrived,
            'arrived_at' => now(),
        ]);

        $this->diningTable?->markOccupied();
    }

    public function cancel(): void
    {
        $this->update(['status' => ReservationStatus::Cancelled]);
        $this->diningTable?->releaseIfNoUpcomingReservation();
    }

    public function markNoShow(): void
    {
        $this->update(['status' => ReservationStatus::NoShow]);
        $this->diningTable?->releaseIfNoUpcomingReservation();
    }

    public static function findTableFor(Carbon $start, int $partySize, ?string $location = null): ?DiningTable
    {
        $span = self::DURATION_MINUTES;

        $busy = self::query()
            ->where('status', ReservationStatus::Confirmed->value)
            ->where('reserved_at', '>', $start->copy()->subMinutes($span))
            ->where('reserved_at', '<', $start->copy()->addMinutes($span))
            ->pluck('dining_table_id');

        return DiningTable::query()
            ->where('is_active', true)
            ->where('capacity', '>=', $partySize)
            ->when($location, fn ($query) => $query->where('location', $location))
            ->whereNotIn('id', $busy)
            ->orderBy('capacity')
            ->orderBy('number')
            ->first();
    }
}
