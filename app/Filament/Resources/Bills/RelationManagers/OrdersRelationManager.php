<?php

namespace App\Filament\Resources\Bills\RelationManagers;

use App\Enums\OrderStatus;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    protected static ?string $title = 'Kelola pesanan';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('code')
            ->paginated(false)
            ->modifyQueryUsing(fn ($query) => $query->where('status', '!=', OrderStatus::Cancelled->value))
            ->columns([
                TextColumn::make('code')->label('Kode pesanan')->weight(FontWeight::Bold),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('items_count')->counts('items')->label('Item'),
                TextColumn::make('total')
                    ->label('Total')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((int) $state, 0, ',', '.')),
                TextColumn::make('created_at')->label('Masuk')->since(),
            ])
            ->recordActions([
                Action::make('cancel')
                    ->label('Batalkan')
                    ->icon('heroicon-m-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => in_array($record->status, [
                        OrderStatus::Received, OrderStatus::Preparing,
                    ], true))
                    ->action(function ($record, $livewire) {
                        $record->cancel();
                        \App\Services\StockService::restoreOrder($record);
                        $livewire->dispatch('bill-updated');
                    }),
            ]);
    }
}
