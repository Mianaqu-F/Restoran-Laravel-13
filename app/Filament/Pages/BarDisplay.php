<?php

namespace App\Filament\Pages;

use App\Enums\Station;

class BarDisplay extends KitchenDisplay
{
    protected static ?string $title = 'Layar Bar';

    protected static ?string $navigationLabel = 'Layar Bar';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'bar';

    protected function station(): Station
    {
        return Station::Bar;
    }
}
