<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\OrderItem;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\DB;

class TopMenuTable extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return User::currentHasRole('owner');
    }

    public function table(Table $table): Table
    {
        $grouped = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->where('orders.created_at', '>=', today()->subDays(29))
            ->selectRaw('MIN(order_items.id) as id, order_items.name as name, SUM(order_items.quantity) as total_qty, SUM(order_items.subtotal) as total_revenue')
            ->groupBy('order_items.name');

        return $table
            ->heading('Menu terlaris (30 hari terakhir)')
            ->query(
                OrderItem::query()
                    ->fromSub($grouped, 'order_items')
                    ->orderByDesc('total_qty')
                    ->limit(5)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('name')
                    ->label('Menu')
                    ->weight('bold'),
                TextColumn::make('total_qty')
                    ->label('Terjual')
                    ->suffix(' porsi'),
                TextColumn::make('total_revenue')
                    ->label('Pendapatan')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((int) $state, 0, ',', '.')),
            ]);
    }
}
