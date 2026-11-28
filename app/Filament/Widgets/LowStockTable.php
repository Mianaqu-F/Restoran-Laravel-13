<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\MenuItems\MenuItemResource;
use App\Models\MenuItem;
use App\Models\User;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStockTable extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return User::currentHasRole('owner', 'cashier')
            && MenuItem::query()
                ->where('track_stock', true)
                ->whereColumn('stock', '<=', 'low_stock_threshold')
                ->exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Stok menipis atau habis')
            ->query(fn () => MenuItem::query()
                ->where('track_stock', true)
                ->whereColumn('stock', '<=', 'low_stock_threshold')
                ->orderBy('stock'))
            ->paginated(false)
            ->recordUrl(fn () => MenuItemResource::getUrl('index'))
            ->columns([
                TextColumn::make('name')
                    ->label('Menu')
                    ->weight(FontWeight::Bold)
                    ->description(fn ($record) => $record->category?->name),

                TextColumn::make('stock')
                    ->label('Sisa stok')
                    ->badge()
                    ->suffix(' porsi')
                    ->color(fn ($state) => $state === 0 ? 'danger' : 'warning'),

                TextColumn::make('status')
                    ->label('Status')
                    ->state(fn ($record) => $record->stock === 0 ? 'Habis' : 'Menipis')
                    ->badge()
                    ->color(fn (string $state) => $state === 'Habis' ? 'danger' : 'warning'),
            ]);
    }
}
