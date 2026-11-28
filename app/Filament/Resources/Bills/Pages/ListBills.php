<?php

namespace App\Filament\Resources\Bills\Pages;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Bills\BillResource;
use App\Models\Bill;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListBills extends ListRecords
{
    protected static string $resource = BillResource::class;

    public function getListeners(): array
    {
        return [
            'bill-updated' => '$refresh',
            'echo-private:staff,StaffBoardUpdated' => '$refresh',
        ];
    }

    public function getTabs(): array
    {
        $tutup = [OrderStatus::Completed->value, OrderStatus::Cancelled->value];

        $aktif = fn (Builder $query) => $query
            ->whereHas('orders', fn ($o) => $o->whereNotIn('status', $tutup));

        $belumBayar = fn (Builder $query) => $query
            ->where('payment_status', PaymentStatus::Unpaid->value)
            ->where('total', '>', 0);

        return [
            'active' => Tab::make('Aktif')
                ->modifyQueryUsing($aktif)
                ->badge($aktif(Bill::query())->count()),
            'unpaid' => Tab::make('Belum dibayar')
                ->modifyQueryUsing($belumBayar)
                ->badge($belumBayar(Bill::query())->count()),
            'done' => Tab::make('Selesai')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereDoesntHave(
                    'orders',
                    fn ($o) => $o->whereNotIn('status', $tutup)
                )),
            'all' => Tab::make('Semua'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'active';
    }
}
