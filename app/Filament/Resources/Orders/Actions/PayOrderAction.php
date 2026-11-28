<?php

namespace App\Filament\Resources\Orders\Actions;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\RawJs;
use App\Models\Bill;

class PayOrderAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'pay';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $toMethod = fn (mixed $state): ?PaymentMethod => $state instanceof PaymentMethod
            ? $state
            : PaymentMethod::tryFrom((string) $state);

        $this
            ->label('Terima pembayaran')
            ->icon('heroicon-o-banknotes')
            ->color('success')
            ->modalHeading('Terima pembayaran')
            ->modalDescription(function (Order $record) {
                $bill = $record->bill;
                $count = $bill->orders()->where('status', '!=', OrderStatus::Cancelled->value)->count();

                return 'Tagihan meja ' . ($record->diningTable?->number ?? '-')
                    . ': ' . $count . ' pesanan, total Rp ' . number_format($bill->total, 0, ',', '.');
            })
            ->modalSubmitActionLabel('Konfirmasi pembayaran')
            ->visible(fn (Order $record) => $record->bill
                && ! $record->bill->isPaid()
                && $record->bill->total > 0
                && $record->status !== OrderStatus::Cancelled)
            ->fillForm(fn (Order $record) => [
                'payment_method' => PaymentMethod::Cash->value,
                'amount_received' => $record->bill->total,
            ])
            ->schema([
                Select::make('payment_method')
                    ->label('Metode pembayaran')
                    ->options(PaymentMethod::class)
                    ->required()
                    ->live()
                    ->native(false),

                TextInput::make('amount_received')
                    ->label('Uang diterima')
                    ->prefix('Rp')
                    ->mask(RawJs::make('$money($input, \',\', \'.\', 0)'))
                    ->stripCharacters('.')
                    ->numeric()
                    ->minValue(0)
                    ->visible(fn (Get $get) => $toMethod($get('payment_method')) === PaymentMethod::Cash)
                    ->required(fn (Get $get) => $toMethod($get('payment_method')) === PaymentMethod::Cash),

                TextInput::make('payment_reference')
                    ->label('No. referensi (opsional)')
                    ->placeholder('Contoh: ID transaksi atau 4 digit terakhir')
                    ->maxLength(100)
                    ->visible(fn (Get $get) => in_array(
                        $toMethod($get('payment_method')),
                        [PaymentMethod::Qris, PaymentMethod::Transfer],
                        true,
                    )),
            ])
            ->action(function (Order $record, array $data, Action $action) use ($toMethod) {
                /** @var Bill $bill */
                $bill = $record->bill()->first();
                $bill->recalculate();

                if ($bill->isPaid()) {
                    Notification::make()->warning()->title('Tagihan ini sudah dibayar')->send();
                    $action->halt();
                }

                $method = $toMethod($data['payment_method'] ?? null);

                if (! $method) {
                    Notification::make()->danger()->title('Pilih metode pembayaran')->send();
                    $action->halt();
                }

                $received = $method === PaymentMethod::Cash
                    ? (int) ($data['amount_received'] ?? 0)
                    : null;

                if ($method === PaymentMethod::Cash && $received < $bill->total) {
                    Notification::make()
                        ->danger()
                        ->title('Uang diterima kurang')
                        ->body('Total tagihan Rp ' . number_format($bill->total, 0, ',', '.'))
                        ->send();

                    $action->halt();
                }

                $bill->markPaid($method, $received, $data['payment_reference'] ?? null);

                $notification = Notification::make()
                    ->success()
                    ->title('Pembayaran diterima');

                if ($method === PaymentMethod::Cash && $bill->change_amount > 0) {
                    $notification->body('Kembalian: Rp ' . number_format($bill->change_amount, 0, ',', '.'));
                }

                $notification->send();
            });
    }
}
