<?php

namespace App\Filament\Resources\Bills\Actions;

use App\Enums\PaymentStatus;
use Filament\Actions\Action;

class PayQrisAction
{
    public static function make(): Action
    {
        return Action::make('payQris')
            ->label('QRIS')
            ->icon('heroicon-m-qr-code')
            ->color('info')
            ->visible(fn ($record)
            => $record->payment_status === PaymentStatus::Unpaid
                && $record->total > 0
                && filled(config('midtrans.server_key')))
            ->modalHeading(fn ($record) => 'QRIS ' . $record->code)
            ->modalWidth('md')
            ->modalContent(fn ($record) => view('filament.qris-modal', ['billId' => $record->getKey()]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }
}
