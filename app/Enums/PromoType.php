<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PromoType: string implements HasLabel
{
    case Percent = 'percent';
    case Fixed = 'fixed';

    public function getLabel(): string
    {
        return match ($this) {
            self::Percent => 'Persen (%)',
            self::Fixed => 'Nominal (Rp)',
        };
    }
}
