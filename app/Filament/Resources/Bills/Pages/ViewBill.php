<?php

namespace App\Filament\Resources\Bills\Pages;

use App\Filament\Resources\Bills\Actions\PayBillAction;
use App\Filament\Resources\Bills\BillResource;
use Filament\Resources\Pages\ViewRecord;
use App\Filament\Resources\Bills\Actions\PayQrisAction;

class ViewBill extends ViewRecord
{
    protected static string $resource = BillResource::class;

    public function getListeners(): array
    {
        return [
            'bill-updated' => '$refresh',
            'echo-private:staff,StaffBoardUpdated' => '$refresh',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [PayBillAction::group()];
    }
}
