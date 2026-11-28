<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $paid = fn (Order $record) => (bool) $record->bill?->isPaid();
        $paidCash = fn (Order $record) => $record->bill?->isPaid()
            && $record->bill->payment_method === PaymentMethod::Cash;
        $paidNonCash = fn (Order $record) => $record->bill?->isPaid()
            && $record->bill->payment_method !== null
            && $record->bill->payment_method !== PaymentMethod::Cash;
        $rupiah = fn ($state) => 'Rp ' . number_format((int) $state, 0, ',', '.');

        return $schema->components([
            Section::make(fn (Order $record) => $record->bill?->isPaid()
                    ? 'Pembayaran: Lunas'
                    : 'Pembayaran: Belum dibayar')
                ->description(fn (Order $record) => $record->bill
                    ? 'Tagihan ' . $record->bill->code . ' · '
                        . $record->bill->orders->where('status', '!=', OrderStatus::Cancelled)->count() . ' pesanan'
                    : null)
                ->icon(fn (Order $record) => $record->bill?->isPaid()
                    ? 'heroicon-o-check-circle'
                    : 'heroicon-o-exclamation-triangle')
                ->iconColor(fn (Order $record) => $record->bill?->isPaid()
                    ? 'success'
                    : 'warning')
                ->schema([
                    TextEntry::make('bill.total')
                        ->label('Total tagihan')
                        ->weight('bold')
                        ->formatStateUsing($rupiah),
                    TextEntry::make('bill.payment_status')
                        ->label('Status pembayaran')
                        ->badge(),
                    TextEntry::make('bill.payment_method')
                        ->label('Metode')
                        ->badge()
                        ->visible($paid),
                    TextEntry::make('bill.paid_at')
                        ->label('Dibayar pada')
                        ->dateTime('d M Y, H:i')
                        ->visible($paid),
                    TextEntry::make('bill.amount_received')
                        ->label('Uang diterima')
                        ->formatStateUsing($rupiah)
                        ->visible($paidCash),
                    TextEntry::make('bill.change_amount')
                        ->label('Kembalian')
                        ->formatStateUsing($rupiah)
                        ->visible($paidCash),
                    TextEntry::make('bill.payment_reference')
                        ->label('No. referensi')
                        ->placeholder('-')
                        ->visible($paidNonCash),
                ])
                ->columns(3)
                ->columnSpanFull(),

            Section::make('Pesanan ini')
                ->schema([
                    TextEntry::make('code')->label('Kode')->copyable(),
                    TextEntry::make('diningTable.number')->label('Meja')->placeholder('-'),
                    TextEntry::make('customer_name')->label('Pemesan')->placeholder('-'),
                    TextEntry::make('type')->label('Tipe')->badge(),
                    TextEntry::make('status')->label('Status pesanan')->badge(),
                    TextEntry::make('created_at')->label('Masuk')->dateTime('d M Y, H:i'),
                ])
                ->columns(3)
                ->columnSpanFull(),

            Section::make('Rincian tagihan')
                ->description('Semua pesanan yang digabung dalam tagihan ini.')
                ->schema([
                    RepeatableEntry::make('bill.orders')
                        ->hiddenLabel()
                        ->schema([
                            TextEntry::make('code')->label('Pesanan')->weight('bold'),
                            TextEntry::make('status')->label('Status')->badge(),
                            TextEntry::make('created_at')->label('Masuk')->dateTime('H:i'),
                            TextEntry::make('total')->label('Subtotal pesanan')->formatStateUsing($rupiah),
                            RepeatableEntry::make('items')
                                ->label('Item')
                                ->schema([
                                    TextEntry::make('name')->label('Menu'),
                                    TextEntry::make('quantity')->label('Jumlah')->prefix('× '),
                                    TextEntry::make('note')->label('Catatan')->placeholder('-'),
                                    TextEntry::make('subtotal')->label('Subtotal')->formatStateUsing($rupiah),
                                ])
                                ->columns(4)
                                ->columnSpanFull(),
                        ])
                        ->columns(4),
                ])
                ->columnSpanFull(),
        ]);
    }
}
