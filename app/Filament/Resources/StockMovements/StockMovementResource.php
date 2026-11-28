<?php

namespace App\Filament\Resources\StockMovements;

use App\Filament\Resources\StockMovements\Pages\ManageStockMovements;
use App\Models\StockMovement;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class StockMovementResource extends Resource
{
    protected static ?string $model = StockMovement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Menu';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Riwayat stok';

    protected static ?string $modelLabel = 'Riwayat stok';

    protected static ?string $pluralModelLabel = 'Riwayat stok';

    public static function canAccess(): bool
    {
        return User::currentHasRole('owner', 'kitchen');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordUrl(null)
            ->recordAction(null)
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y, H:i')
                    ->description(fn ($record) => $record->created_at->diffForHumans()),

                TextColumn::make('menuItem.name')
                    ->label('Menu')
                    ->weight(FontWeight::Bold)
                    ->searchable(),

                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'sale' => 'Terjual',
                        'restock' => 'Barang masuk',
                        'adjustment' => 'Koreksi',
                        'cancel' => 'Pesanan batal',
                        default => $state,
                    })
                    ->color(fn (string $state) => match ($state) {
                        'sale' => 'gray',
                        'restock' => 'success',
                        'adjustment' => 'warning',
                        'cancel' => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('quantity')
                    ->label('Jumlah')
                    ->weight(FontWeight::Bold)
                    ->formatStateUsing(fn ($state) => ($state > 0 ? '+' : '') . $state)
                    ->color(fn ($state) => $state > 0 ? 'success' : 'danger'),

                TextColumn::make('stock_after')
                    ->label('Stok akhir'),

                TextColumn::make('user.name')
                    ->label('Oleh')
                    ->placeholder('Pelanggan / sistem'),

                TextColumn::make('note')
                    ->label('Catatan')
                    ->placeholder('-')
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options([
                        'sale' => 'Terjual',
                        'restock' => 'Barang masuk',
                        'adjustment' => 'Koreksi',
                        'cancel' => 'Pesanan batal',
                    ]),

                SelectFilter::make('menu_item_id')
                    ->label('Menu')
                    ->relationship('menuItem', 'name')
                    ->searchable()
                    ->preload(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStockMovements::route('/'),
        ];
    }
}
