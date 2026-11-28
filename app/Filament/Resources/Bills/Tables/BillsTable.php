<?php

namespace App\Filament\Resources\Bills\Tables;

use App\Enums\OrderStatus;
use App\Filament\Resources\Bills\Actions\PayBillAction;
use App\Filament\Resources\Bills\BillResource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BillsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['diningTable', 'orders'])
                ->withCount(['orders' => fn ($q) => $q->where('status', '!=', OrderStatus::Cancelled->value)]))
            ->defaultSort('id', 'desc')
            ->recordUrl(null)
            ->columns([
                TextColumn::make('code')
                    ->label('Kode bill')
                    ->weight(FontWeight::Bold)
                    ->color('primary')
                    ->searchable()
                    ->url(fn ($record) => BillResource::getUrl('view', ['record' => $record])),

                TextColumn::make('diningTable.number')
                    ->label('Meja'),

                TextColumn::make('orders_count')
                    ->label('Pesanan')
                    ->formatStateUsing(fn ($state) => $state . ' pesanan'),

                TextColumn::make('total')
                    ->label('Total')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((int) $state, 0, ',', '.')),

                TextColumn::make('progress')
                    ->label('Status')
                    ->badge()
                    ->state(fn ($record) => $record->progress()),

                TextColumn::make('payment_status')
                    ->label('Pembayaran')
                    ->badge(),

                TextColumn::make('payment_method')
                    ->label('Metode')
                    ->badge()
                    ->placeholder('-'),

                TextColumn::make('created_at')
                    ->label('Masuk')
                    ->since(),
            ])
            ->recordActions([
                PayBillAction::group(),
            ])
            ->poll('30s');
    }
}
