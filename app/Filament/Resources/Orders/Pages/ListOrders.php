<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getListeners(): array
    {
        return array_merge(parent::getListeners(), [
            'echo-private:staff,StaffBoardUpdated' => '$refresh',
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getTabs(): array
    {
        $finished = [OrderStatus::Completed->value, OrderStatus::Cancelled->value];

        $unpaid = fn (Builder $query) => $query
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->whereHas('bill', fn (Builder $bill) => $bill
                ->where('payment_status', PaymentStatus::Unpaid->value)
                ->where('total', '>', 0));

        return [
            'active' => Tab::make('Aktif')
                ->badge(Order::whereNotIn('status', $finished)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotIn('status', $finished)),
            'unpaid' => Tab::make('Belum dibayar')
                ->badge($unpaid(Order::query())->count())
                ->badgeColor('warning')
                ->modifyQueryUsing($unpaid),
            'done' => Tab::make('Selesai')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', $finished)),
            'all' => Tab::make('Semua'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'active';
    }
}
