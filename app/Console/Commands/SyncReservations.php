<?php

namespace App\Console\Commands;

use App\Enums\ReservationStatus;
use App\Enums\TableStatus;
use App\Models\DiningTable;
use App\Models\Reservation;
use Illuminate\Console\Command;

class SyncReservations extends Command
{
    protected $signature = 'reservations:sync';

    protected $description = 'Perbarui status meja dan reservasi sesuai waktu';

    public function handle(): int
    {
        $now = now();

        // 1. Reservasi yang terlambat lebih dari 30 menit -> Tidak datang
        //    (dilewati kalau mejanya sudah terisi, mungkin tamunya sudah duduk)
        Reservation::query()
            ->where('status', ReservationStatus::Confirmed->value)
            ->where('reserved_at', '<', $now->copy()->subMinutes(Reservation::LATE_GRACE_MINUTES))
            ->with('diningTable')
            ->get()
            ->each(fn ($reservation) => $reservation->markNoShow());

        // 2. Reservasi yang mulai dalam 60 menit -> meja jadi Dipesan
        Reservation::query()
            ->where('status', ReservationStatus::Confirmed->value)
            ->whereBetween('reserved_at', [ $now->copy()->subMinutes(Reservation::LATE_GRACE_MINUTES), $now->copy()->addMinutes(Reservation::HOLD_MINUTES), ])
            ->with('diningTable')
            ->get()
            ->each(function (Reservation $reservation) {
                if ($reservation->diningTable?->status === TableStatus::Available) {
                    $reservation->diningTable->markReserved();
                }
            });

        // 3. Meja Dipesan yang sudah tidak punya reservasi aktif -> Kosong
        /** @var \Illuminate\Database\Eloquent\Collection<int, DiningTable> $reservedTables */
        $reservedTables = DiningTable::query()
            ->where('status', TableStatus::Reserved->value)
            ->get();

        foreach ($reservedTables as $table) {
            $table->releaseIfNoUpcomingReservation();
        }
        return self::SUCCESS;
    }
}
