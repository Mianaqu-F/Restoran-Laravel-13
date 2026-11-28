<?php

namespace App\Filament\Resources\Bills\Actions;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Bill;
use App\Services\MidtransQris;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\RawJs;

class PayBillAction
{
    public static function group(): ActionGroup
    {
        return ActionGroup::make([
            self::cash(),
            PayQrisAction::make(),
            self::manual(PaymentMethod::Transfer, 'payTransfer', 'Transfer bank', 'heroicon-m-building-library'),
            self::manual(PaymentMethod::Qris, 'payQrisManual', 'QRIS (manual)', 'heroicon-m-qr-code')
                ->visible(fn ($record) => self::payable($record) && blank(config('midtrans.server_key'))),
        ])
            ->label('Terima pembayaran')
            ->icon('heroicon-m-banknotes')
            ->color('success')
            ->button();
    }

    protected static function payable($record): bool
    {
        return $record->payment_status === PaymentStatus::Unpaid && $record->total > 0;
    }

    protected static function base(string $name, string $label, string $icon): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->visible(fn ($record) => self::payable($record))
            ->modalHeading(fn ($record) => $label . ' ' . $record->code)
            ->modalDescription(fn ($record) => 'Total tagihan: Rp ' . number_format((int) $record->total, 0, ',', '.'))
            ->modalSubmitActionLabel('Konfirmasi pembayaran');
    }

    public static function cash(): Action
    {
        return self::base('payCash', 'Tunai', 'heroicon-m-banknotes')
            ->schema([
                TextInput::make('amount_received')
                    ->label('Uang diterima')
                    ->prefix('Rp')
                    ->mask(RawJs::make('$money($input, \',\', \'.\', 0)'))
                    ->stripCharacters('.')
                    ->inputMode('numeric')
                    ->required(),
            ])
            ->action(function (array $data, $record, $action, $livewire) {
                self::settle($record, PaymentMethod::Cash, (int) $data['amount_received'], null, $action, $livewire);
            });
    }

    public static function manual(PaymentMethod $method, string $name, string $label, string $icon): Action
    {
        return self::base($name, $label, $icon)
            ->schema([
                TextInput::make('payment_reference')
                    ->label('No. referensi (opsional)')
                    ->maxLength(100),
            ])
            ->action(function (array $data, $record, $action, $livewire) use ($method) {
                self::settle($record, $method, null, $data['payment_reference'] ?? null, $action, $livewire);
            });
    }

    protected static function settle($record, PaymentMethod $method, ?int $received, ?string $reference, $action, $livewire): void
    {
        $bill = Bill::query()->findOrFail($record->getKey());
        $bill->recalculate();

        if ($bill->isPaid()) {
            Notification::make()->title('Tagihan ini sudah lunas')->warning()->send();

            return;
        }

        if ($method === PaymentMethod::Cash && ($received === null || $received < $bill->total)) {
            Notification::make()
                ->title('Uang yang diterima kurang dari total tagihan')
                ->danger()
                ->send();

            $action->halt();
        }

        if (! $bill->markPaid($method, $received, $reference)) {
            Notification::make()->title('Tagihan ini sudah lunas')->warning()->send();

            return;
        }

        if ($bill->midtrans_order_id) {
            MidtransQris::expire($bill);
        }

        $bill->refresh();

        $notif = Notification::make()->title('Pembayaran ' . $bill->code . ' berhasil')->success();

        if ($method === PaymentMethod::Cash) {
            $notif->body('Kembalian: Rp ' . number_format($bill->change_amount, 0, ',', '.'));
        }

        $notif->send();
        $livewire->dispatch('bill-updated');
    }
}
