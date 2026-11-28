<?php

namespace App\Filament\Resources\DiningTables\Pages;

use App\Filament\Resources\DiningTables\DiningTableResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions\Action;

class ListDiningTables extends ListRecords
{
    protected static string $resource = DiningTableResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printAll')
                ->label('Cetak semua QR')
                ->icon('heroicon-m-printer')
                ->color('gray')
                ->url(route('tables.qr.all'), shouldOpenInNewTab: true),

            CreateAction::make(),
        ];
    }

    protected function getListeners(): array
    {
        return array_merge(parent::getListeners(), [
            'echo-private:staff,StaffBoardUpdated' => '$refresh',
        ]);
    }
}
