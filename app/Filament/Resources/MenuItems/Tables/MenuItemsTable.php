<?php

namespace App\Filament\Resources\MenuItems\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use App\Services\StockService;

class MenuItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->poll('2s')
            ->recordUrl(null)
            ->columns([
                ImageColumn::make('image')
                    ->label('Foto')
                    ->disk('public')
                    ->square(),
                TextColumn::make('name')
                    ->label('Menu')
                    ->description(fn ($record) => $record->category?->name)
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('price')
                    ->label('Harga')
                    ->formatStateUsing(fn ($record) => 'Rp ' . number_format($record->current_price, 0, ',', '.'))
                    ->description(fn ($record) => ($record->is_promo && $record->promo_price)
                        ? 'Normal: Rp ' . number_format($record->price, 0, ',', '.')
                        : null)
                    ->color(fn ($record) => $record->is_promo ? 'danger' : null),
                IconColumn::make('is_best_seller')
                    ->label('Best seller')
                    ->boolean(),
                IconColumn::make('is_new')
                    ->label('Baru')
                    ->boolean(),
                IconColumn::make('is_promo')
                    ->label('Promo')
                    ->boolean(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(function ($record) {
                        if ($record->track_stock && $record->stock <= 0) {
                            return 'Habis';
                        }

                        if (! $record->is_available) {
                            return 'Dimatikan';
                        }

                        if ($record->track_stock && $record->isLowStock()) {
                            return 'Menipis';
                        }

                        return 'Tersedia';
                    })
                    ->color(fn (string $state) => match ($state) {
                        'Tersedia' => 'success',
                        'Menipis' => 'warning',
                        'Habis' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('stock')
                    ->label('Stok')
                    ->badge()
                    ->state(fn ($record) => $record->track_stock ? $record->stock : null)
                    ->placeholder('Tidak dilacak')
                    ->color(fn ($record) => ! $record->track_stock ? 'gray'
                        : ($record->stock === 0 ? 'danger' : ($record->isLowStock() ? 'warning' : 'success'))),
            ])
            ->defaultSort('sort_order')
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name'),
                TernaryFilter::make('is_available')
                    ->label('Ketersediaan')
                    ->trueLabel('Menyala')
                    ->falseLabel('Dimatikan atau habis'),
                TernaryFilter::make('is_promo')
                    ->label('Promo')
                    ->trueLabel('Sedang promo')
                    ->falseLabel('Tidak promo'),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn () => User::currentHasRole('owner')),
                Action::make('toggleAvailability')
                    ->label(fn ($record) => $record->is_available ? 'Matikan' : 'Nyalakan')
                    ->icon(fn ($record) => $record->is_available ? 'heroicon-m-eye-slash' : 'heroicon-m-eye')
                    ->color('gray')
                    ->iconButton()
                    ->tooltip(fn ($record) => $record->is_available
                        ? 'Matikan menu ini (pelanggan tidak bisa memesan)'
                        : 'Nyalakan kembali menu ini')
                    ->visible(fn () => User::currentHasRole('owner'))
                    ->action(function ($record) {
                        if (! $record->is_available && $record->track_stock && $record->stock <= 0) {
                            Notification::make()
                                ->title('Stok masih 0')
                                ->body('Tambah stok lewat "Atur stok" dulu, nanti menu menyala otomatis.')
                                ->warning()
                                ->send();

                            return;
                        }

                        $record->update(['is_available' => ! $record->is_available]);
                    }),
                Action::make('stock')
                    ->label('Atur stok')
                    ->icon('heroicon-m-archive-box')
                    ->color('info')
                    ->iconButton()
                    ->tooltip('Tambah atau koreksi stok')
                    ->visible(fn ($record) => $record->track_stock && User::currentHasRole('owner', 'kitchen'))
                    ->modalHeading(fn ($record) => 'Atur stok: ' . $record->name)
                    ->modalDescription(fn ($record) => 'Stok saat ini: ' . $record->stock)
                    ->closeModalByClickingAway(false)
                    ->schema([
                        Select::make('mode')
                            ->label('Jenis')
                            ->native(false)
                            ->required()
                            ->default('restock')
                            ->options([
                                'restock' => 'Tambah stok (barang masuk)',
                                'adjustment' => 'Koreksi (isi jumlah stok sebenarnya)',
                            ]),
                        TextInput::make('quantity')
                            ->label('Jumlah')
                            ->numeric()
                            ->required()
                            ->minValue(0),
                        TextInput::make('note')
                            ->label('Catatan')
                            ->maxLength(120),
                    ])
                    ->action(function (array $data, $record) {
                        $qty = (int) $data['quantity'];

                        $delta = $data['mode'] === 'restock' ? $qty : $qty - $record->stock;

                        if ($delta === 0) {
                            return;
                        }

                        StockService::adjust($record, $delta, $data['mode'], $data['note'] ?? null);

                        Notification::make()->title('Stok diperbarui')->success()->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ])->visible(fn () => User::currentHasRole('owner')),
            ])
            ->emptyStateHeading('Belum ada menu')
            ->emptyStateDescription('Tambahkan menu pertama, lengkap dengan foto dan harga.');
    }

}
