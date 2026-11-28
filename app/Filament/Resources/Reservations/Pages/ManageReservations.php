<?php

namespace App\Filament\Resources\Reservations\Pages;

use App\Enums\ReservationStatus;
use App\Filament\Resources\Reservations\ReservationResource;
use App\Models\Reservation;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManageReservations extends ManageRecords
{
    protected static string $resource = ReservationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah reservasi')
                ->modalHeading('Tambah reservasi')
                ->createAnother(false)
                ->closeModalByClickingAway(false)
                ->mutateDataUsing(fn (array $data) => ReservationResource::combine($data)),
        ];
    }

    public function getTabs(): array
    {
        $confirmed = ReservationStatus::Confirmed->value;

        return [
            'upcoming' => Tab::make('Akan datang')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $confirmed))
                ->badge(Reservation::query()->where('status', $confirmed)->count()),
            'history' => Tab::make('Riwayat')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', '!=', $confirmed)),
            'all' => Tab::make('Semua'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'upcoming';
    }
}
