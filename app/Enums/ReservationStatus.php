<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum ReservationStatus: string implements HasColor, HasIcon, HasLabel
{
    case Confirmed = 'confirmed';
    case Arrived = 'arrived';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function getLabel(): string
    {
        return match ($this) {
            self::Confirmed => 'Dikonfirmasi',
            self::Arrived => 'Sudah datang',
            self::Cancelled => 'Dibatalkan',
            self::NoShow => 'Tidak datang',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Confirmed => 'info',
            self::Arrived => 'success',
            self::Cancelled => 'gray',
            self::NoShow => 'danger',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Confirmed => 'heroicon-m-calendar-days',
            self::Arrived => 'heroicon-m-check-badge',
            self::Cancelled => 'heroicon-m-x-circle',
            self::NoShow => 'heroicon-m-user-minus',
        };
    }
}
