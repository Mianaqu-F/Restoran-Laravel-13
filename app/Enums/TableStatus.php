<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum TableStatus: string implements HasLabel, HasColor
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Occupied = 'occupied';
    case Cleaning = 'cleaning';

    public function getLabel(): string
    {
        return match ($this) {
            self::Available => 'Kosong',
            self::Reserved => 'Dipesan',
            self::Occupied => 'Terisi',
            self::Cleaning => 'Dibersihkan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Reserved => 'warning',
            self::Occupied => 'danger',
            self::Cleaning => 'info',
        };
    }
}
