<?php

namespace App\Filament\Widgets;

use App\Models\Review;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ReviewStats extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        return User::currentHasRole('owner');
    }

    protected function getStats(): array
    {
        $count = Review::count();
        $avg = $count ? number_format((float) Review::avg('rating'), 1) : '-';

        return [
            Stat::make('Rata-rata rating', $count ? "{$avg} / 5" : '-')
                ->description('Dari semua ulasan pelanggan')
                ->color('warning'),
            Stat::make('Jumlah ulasan', $count),
            Stat::make('Perlu perhatian', Review::where('rating', '<=', 2)->count())
                ->description('Ulasan 1 sampai 2 bintang')
                ->color('danger'),
        ];
    }
}
