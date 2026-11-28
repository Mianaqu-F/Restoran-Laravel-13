<?php

namespace App\Filament\Resources\DiningTables\Tables;

use App\Enums\PaymentStatus;
use App\Enums\TableLocation;
use App\Enums\TableStatus;
use App\Models\Bill;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DiningTablesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('number')
            ->paginated(false)
            ->contentGrid(['md' => 2, 'xl' => 3])
            ->recordUrl(null)
            ->columns([
                Stack::make([
                    Split::make([
                        TextColumn::make('number')
                            ->label('Meja')
                            ->weight(FontWeight::Bold)
                            ->size(TextSize::Large)
                            ->searchable(),
                        TextColumn::make('status')
                            ->label('Status')
                            ->badge()
                            ->grow(false),
                    ]),

                    Split::make([
                        TextColumn::make('location')
                            ->label('Lokasi')
                            ->badge()
                            ->grow(false),
                        TextColumn::make('capacity')
                            ->label('Kapasitas')
                            ->icon('heroicon-m-users')
                            ->color('gray')
                            ->formatStateUsing(fn ($state) => $state . ' kursi'),
                        ToggleColumn::make('is_active')
                            ->label('Aktif')
                            ->tooltip('Aktifkan / nonaktifkan meja')
                            ->grow(false),
                    ]),

                    TextColumn::make('tagihan')
                        ->state(function ($record) {
                            $bill = Bill::query()
                                ->where('dining_table_id', $record->id)
                                ->where('payment_status', PaymentStatus::Unpaid->value)
                                ->where('total', '>', 0)
                                ->latest('id')
                                ->first();

                            return $bill
                                ? 'Belum dibayar: Rp ' . number_format((int) $bill->total, 0, ',', '.')
                                : null;
                        })
                        ->icon('heroicon-m-receipt-percent')
                        ->color('warning')
                        ->weight(FontWeight::SemiBold),

                    TextColumn::make('next_reservation')
                        ->state(function ($record) {
                            $r = $record->nextReservation();

                            if (! $r) {
                                return null;
                            }

                            $when = $r->reserved_at->isToday()
                                ? $r->reserved_at->format('H:i')
                                : $r->reserved_at->format('d M, H:i');

                            return "Reservasi {$when} · {$r->customer_name}";
                        })
                        ->icon('heroicon-m-calendar-days')
                        ->color('info')
                        ->weight(FontWeight::SemiBold),
                ])->space(3),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(TableStatus::class),
                SelectFilter::make('location')->label('Lokasi')->options(TableLocation::class),
            ])
            ->recordActions([
                Action::make('start')
                    ->label('Mulai makan')
                    ->icon('heroicon-m-user-group')
                    ->color('success')
                    ->button()
                    ->visible(fn ($record) => $record->status === TableStatus::Available)
                    ->requiresConfirmation(fn ($record) => (bool) $record->nextReservation()
                        ?->reserved_at->lte(now()->addMinutes(\App\Models\Reservation::HOLD_MINUTES)))
                    ->modalHeading('Meja ini sudah dipesan')
                    ->modalDescription(function ($record) {
                        $r = $record->nextReservation();

                        return $r
                            ? "Ada reservasi {$r->customer_name} jam {$r->reserved_at->format('H:i')}. Tetap mulai makan?"
                            : null;
                    })
                    ->action(fn ($record) => $record->markOccupied()),

                Action::make('finish')
                    ->label('Selesai makan')
                    ->icon('heroicon-m-check-circle')
                    ->color('warning')
                    ->button()
                    ->visible(fn ($record) => $record->status === TableStatus::Occupied)
                    ->disabled(fn ($record) => $record->hasOpenOrders())
                    ->tooltip(fn ($record) => $record->hasOpenOrders()
                        ? 'Masih ada pesanan yang belum selesai'
                        : null)
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->markCleaning()),

                Action::make('clean')
                    ->label('Sudah bersih')
                    ->icon('heroicon-m-sparkles')
                    ->color('info')
                    ->button()
                    ->visible(fn ($record) => $record->status === TableStatus::Cleaning)
                    ->action(fn ($record) => $record->markAvailable()),

                Action::make('menu')
                    ->label('Lihat menu')
                    ->icon('heroicon-m-eye')
                    ->iconButton()
                    ->tooltip('Lihat menu pelanggan')
                    ->url(fn ($record) => route('customer.menu', $record->qr_token), shouldOpenInNewTab: true),

                Action::make('printQr')
                    ->label('Cetak QR')
                    ->icon('heroicon-m-qr-code')
                    ->iconButton()
                    ->tooltip('Cetak QR meja')
                    ->url(fn ($record) => route('tables.qr', $record), shouldOpenInNewTab: true),

                EditAction::make()
                    ->iconButton()
                    ->tooltip('Ubah meja'),
            ])
            ->poll('30s');
    }
}
