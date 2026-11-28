<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\Actions\PayOrderAction;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Grouping\Group;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('diningTable.number')
                    ->label('Meja')
                    ->placeholder('-'),
                TextColumn::make('customer_name')
                    ->label('Pemesan')
                    ->placeholder('-'),
                TextColumn::make('items_count')
                    ->label('Item')
                    ->counts('items'),
                TextColumn::make('total')
                    ->label('Total pesanan')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state, 0, ',', '.')),
                TextColumn::make('bill.total')
                    ->label('Total tagihan')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((int) $state, 0, ',', '.'))
                    ->description(fn (Order $record) => $record->bill?->code),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('bill.payment_status')
                    ->label('Pembayaran')
                    ->badge(),
                TextColumn::make('bill.payment_method')
                    ->label('Metode')
                    ->badge()
                    ->placeholder('-'),
                TextColumn::make('created_at')
                    ->label('Masuk')
                    ->since(),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('30s')
            ->groups([
                Group::make('bill.code')
                    ->label('Tagihan')
                    ->collapsible()
                    ->titlePrefixedWithLabel(false)
                    ->getTitleFromRecordUsing(function ($record): string {
                        /** @var Order $record */
                        $bill = $record->bill;

                        return $bill
                            ? $bill->code . ' · Meja ' . $record->diningTable?->number
                            : 'Tanpa tagihan';
                    })
                    ->getDescriptionFromRecordUsing(function ($record): ?string {
                        /** @var Order $record */
                        $bill = $record->bill;

                        if (! $bill) {
                            return null;
                        }

                        return $bill->orders()->count() . ' pesanan · Total Rp '
                            . number_format($bill->total, 0, ',', '.')
                            . ' · ' . $bill->payment_status->getLabel();
                    }),
            ])
            ->defaultGroup('bill.code')
            ->groupingSettingsHidden()
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(OrderStatus::class),
                SelectFilter::make('payment_status')
                    ->label('Pembayaran')
                    ->options(PaymentStatus::class)
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('bill', fn (Builder $q) => $q->where('payment_status', $data['value']))
                        : $query),
                SelectFilter::make('payment_method')
                    ->label('Metode')
                    ->options(PaymentMethod::class)
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('bill', fn (Builder $q) => $q->where('payment_method', $data['value']))
                        : $query),
            ])
            ->recordActions([
                Action::make('advance')
                    ->label(fn (Order $record) => match ($record->status) {
                        OrderStatus::Received => 'Mulai masak',
                        OrderStatus::Preparing => 'Tandai siap',
                        OrderStatus::Ready => 'Antar',
                        default => 'Lanjut',
                    })
                    ->icon('heroicon-o-arrow-right-circle')
                    ->color('primary')
                    ->visible(fn (Order $record) => $record->nextStatus() !== null)
                    ->action(fn (Order $record) => $record->advance()),

                PayOrderAction::make(),

                ActionGroup::make([
                    ViewAction::make(),
                    Action::make('cancel')
                        ->label('Batalkan pesanan')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(fn (Order $record) => in_array($record->status, [OrderStatus::Received, OrderStatus::Preparing], true))
                        ->action(fn (Order $record) => $record->cancel()),
                ]),
            ])
            ->emptyStateHeading('Belum ada pesanan')
            ->emptyStateDescription('Pesanan dari pelanggan yang scan QR akan muncul di sini.');
    }
}
