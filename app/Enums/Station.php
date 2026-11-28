<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Station: string implements HasLabel
{
    case Kitchen = 'kitchen';
    case Bar = 'bar';

    public function getLabel(): string
    {
        return match ($this) {
            self::Kitchen => 'Dapur',
            self::Bar => 'Bar',
        };
    }
}
