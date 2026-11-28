<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Bill;
use App\Models\Order;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Enums\TableStatus;
use App\Models\DiningTable;

class SalesOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '30s';

    public static function canView(): bool
    {
        return User::currentHasRole('owner', 'cashier');
    }

    protected function getStats(): array
    {
        $rupiah = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
        $paid = PaymentStatus::Paid->value;
        $unpaid = PaymentStatus::Unpaid->value;
        $closed = [OrderStatus::Completed->value, OrderStatus::Cancelled->value];

        $revenueToday = (int) Bill::query()->where('payment_status', $paid)->whereDate('paid_at', today())->sum('total');
        $revenueYesterday = (int) Bill::query()->where('payment_status', $paid)->whereDate('paid_at', today()->subDay())->sum('total');
        $activeTables = DiningTable::query()->where('is_active', true)->count();
        $occupiedTables = DiningTable::query()
            ->where('is_active', true)
            ->where('status', TableStatus::Occupied->value)
            ->count();

        $ordersToday = Order::query()
            ->whereDate('created_at', today())
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->count();
        $inProgress = Order::query()->whereNotIn('status', $closed)->count();

        $unpaidTotal = (int) Bill::query()->where('payment_status', $unpaid)->where('total', '>', 0)->sum('total');
        $unpaidCount = Bill::query()->where('payment_status', $unpaid)->where('total', '>', 0)->count();

        $change = $revenueYesterday > 0
            ? (int) round((($revenueToday - $revenueYesterday) / $revenueYesterday) * 100)
            : null;

        $description = match (true) {
            $change === null => 'Belum ada transaksi kemarin',
            $change > 0 => "↑ {$change}% dari kemarin",
            $change < 0 => '↓ ' . abs($change) . '% dari kemarin',
            default => 'Sama seperti kemarin',
        };

        $color = match (true) {
            $change === null, $change === 0 => 'gray',
            $change > 0 => 'success',
            default => 'danger',
        };

        return [
            Stat::make('Omzet hari ini', $rupiah($revenueToday))
                ->description($description)
                ->color($color),

            Stat::make('Pesanan hari ini', $ordersToday)
                ->description($inProgress . ' masih diproses')
                ->descriptionIcon('heroicon-m-fire')
                ->color('info'),

            Stat::make('Meja terisi', $occupiedTables . ' / ' . $activeTables)
                ->description(($activeTables - $occupiedTables) . ' meja belum terisi')
                ->descriptionIcon('heroicon-m-squares-2x2')
                ->color($occupiedTables > 0 ? 'success' : 'gray'),

            Stat::make('Belum dibayar', $rupiah($unpaidTotal))
                ->description($unpaidCount . ' tagihan terbuka')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),
        ];
    }
}
