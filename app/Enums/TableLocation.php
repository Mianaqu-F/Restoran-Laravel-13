<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum TableLocation: string implements HasLabel, HasColor
{
    case Indoor = 'indoor';
    case Outdoor = 'outdoor';
    case Vip = 'vip';

    public function getLabel(): string
    {
        return match ($this) {
            self::Indoor => 'Indoor',
            self::Outdoor => 'Outdoor',
            self::Vip => 'VIP',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Indoor => 'info',
            self::Outdoor => 'success',
            self::Vip => 'warning',
        };
    }
}
