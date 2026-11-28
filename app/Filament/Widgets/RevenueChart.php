<?php

namespace App\Filament\Widgets;

use App\Enums\PaymentStatus;
use App\Models\Bill;
use App\Models\User;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class RevenueChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public ?string $filter = '7';

    public static function canView(): bool
    {
        return User::currentHasRole('owner');
    }

    public function getHeading(): ?string
    {
        return 'Omzet';
    }

    protected function getFilters(): ?array
    {
        return [
            '7' => '7 hari terakhir',
            '30' => '30 hari terakhir',
            'month' => 'Bulan ini',
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getMaxHeight(): ?string
    {
        return '240px';
    }

    protected function getData(): array
    {
        [$start, $end] = match ($this->filter) {
            '30' => [today()->subDays(29), today()],
            'month' => [today()->startOfMonth(), today()],
            default => [today()->subDays(6), today()],
        };

        $totals = Bill::query()
            ->selectRaw('DATE(paid_at) as day, SUM(total) as revenue')
            ->where('payment_status', PaymentStatus::Paid->value)
            ->whereBetween('paid_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->groupBy('day')
            ->pluck('revenue', 'day');

        $labels = [];
        $data = [];

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $labels[] = $date->translatedFormat('d M');
            $data[] = (int) ($totals[$date->toDateString()] ?? 0);
        }

        return [
            'datasets' => [[
                'label' => 'Omzet (Rp)',
                'data' => $data,
                'fill' => true,
                'tension' => 0.3,
                'borderColor' => '#ea580c',
                'backgroundColor' => 'rgba(234, 88, 12, 0.12)',
            ]],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
        {
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: (value) => 'Rp ' + Number(value).toLocaleString('id-ID') },
                },
            },
        }
        JS);
    }
}
