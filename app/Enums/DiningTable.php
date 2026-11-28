<?php

namespace App\Models;

use App\Enums\TableLocation;
use App\Enums\TableStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DiningTable extends Model
{
    protected $fillable = [
        'number', 'capacity', 'location', 'status', 'qr_token', 'is_active',
    ];

    protected $casts = [
        'location' => TableLocation::class,
        'status' => TableStatus::class,
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (DiningTable $table) {
            $table->qr_token ??= (string) Str::uuid();
        });
    }

    // Ada reservasi yang mendekati jamnya
    public function markReserved(): void
    {
        if ($this->status === TableStatus::Available) {
            $this->update(['status' => TableStatus::Reserved]);
        }
    }

    // Pelanggan duduk / pesanan dine-in dibuat
    public function markOccupied(): void
    {
        if (in_array($this->status, [TableStatus::Available, TableStatus::Reserved], true)) {
            $this->update(['status' => TableStatus::Occupied]);
        }
    }

    // Pelanggan selesai dan membayar, meja perlu dibereskan
    public function markCleaning(): void
    {
        if ($this->status === TableStatus::Occupied) {
            $this->update(['status' => TableStatus::Cleaning]);
        }
    }

    // Meja sudah bersih, atau reservasi batal
    public function markAvailable(): void
    {
        $this->update(['status' => TableStatus::Available]);
    }
}
