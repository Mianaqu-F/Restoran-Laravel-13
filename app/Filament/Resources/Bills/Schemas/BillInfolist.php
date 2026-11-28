<?php

namespace App\Filament\Resources\Bills\Schemas;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;

class BillInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $rupiah = fn ($state) => 'Rp ' . number_format((int) $state, 0, ',', '.');

        return $schema->components([
            Section::make('Tagihan')
                ->columns(3)
                ->schema([
                    TextEntry::make('code')->label('Kode bill')->weight(FontWeight::Bold),
                    TextEntry::make('diningTable.number')->label('Meja'),
                    TextEntry::make('total')->label('Total tagihan')->weight(FontWeight::Bold)->formatStateUsing($rupiah),
                    TextEntry::make('payment_status')->label('Pembayaran')->badge(),
                    TextEntry::make('payment_method')
                        ->label('Metode')
                        ->badge()
                        ->visible(fn ($record) => $record->payment_status === PaymentStatus::Paid),
                    TextEntry::make('paid_at')
                        ->label('Dibayar pada')
                        ->dateTime('d M Y, H:i')
                        ->visible(fn ($record) => $record->payment_status === PaymentStatus::Paid),
                    TextEntry::make('amount_received')
                        ->label('Uang diterima')
                        ->formatStateUsing($rupiah)
                        ->visible(fn ($record) => $record->payment_method === PaymentMethod::Cash),
                    TextEntry::make('change_amount')
                        ->label('Kembalian')
                        ->formatStateUsing($rupiah)
                        ->visible(fn ($record) => $record->payment_method === PaymentMethod::Cash),
                    TextEntry::make('payment_reference')
                        ->label('No. referensi')
                        ->visible(fn ($record) => filled($record->payment_reference)),
                    TextEntry::make('discount_total')
                        ->label('Diskon promo')
                        ->state(fn ($record) => '− Rp ' . number_format($record->discountTotal(), 0, ',', '.')
                            . ' (' . $record->promoCodesUsed() . ')')
                        ->color('success')
                        ->visible(fn ($record) => $record->discountTotal() > 0),
                ]),

            Section::make('Rincian pesanan')
                ->schema([
                    RepeatableEntry::make('activeOrders')
                        ->label('')
                        ->contained(true)
                        ->hiddenLabel()
                        ->schema([
                            TextEntry::make('code')->label('Kode pesanan')->weight(FontWeight::Bold),
                            TextEntry::make('status')->label('Status')->badge(),
                            TextEntry::make('created_at')->label('Masuk')->since(),

                            RepeatableEntry::make('items')
                                ->label('Menu')
                                ->columnSpanFull()
                                ->hiddenLabel()
                                ->columns(4)
                                ->schema([
                                    TextEntry::make('name')->label('Menu'),
                                    TextEntry::make('quantity')->label('Jumlah'),
                                    TextEntry::make('price')->label('Harga')->formatStateUsing($rupiah),
                                    TextEntry::make('subtotal')->label('Subtotal')->formatStateUsing($rupiah),
                                ]),
                        ])
                        ->columns(3),
                ]),
        ]);
    }
}
