<?php

namespace App\Filament\Resources\Reservations;

use App\Enums\ReservationStatus;
use App\Enums\TableStatus;
use App\Filament\Resources\Reservations\Pages\ManageReservations;
use App\Models\DiningTable;
use App\Models\Reservation;
use App\Models\User;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;
use Filament\Forms\Components\DatePicker;
use Illuminate\Support\Carbon;

class ReservationResource extends Resource
{
    protected static ?string $model = Reservation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Reservasi';

    protected static ?string $modelLabel = 'Reservasi';

    protected static ?string $pluralModelLabel = 'Reservasi';

    protected static ?string $recordTitleAttribute = 'code';

    public static function canAccess(): bool
    {
        return User::currentHasRole('owner', 'cashier');
    }

    public static function timeSlots(): array
    {
        $slots = [];

        for ($m = 8 * 60; $m <= 23 * 60; $m += 5) {
            $time = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
            $slots[$time] = $time;
        }

        return $slots;
    }

    public static function combine(array $data): array
    {
        $data['reserved_at'] = Carbon::parse($data['reserve_date'] . ' ' . $data['reserve_time']);
        unset($data['reserve_date'], $data['reserve_time']);

        return $data;
    }

    public static function split(array $data): array
    {
        $at = Carbon::parse($data['reserved_at']);
        $data['reserve_date'] = $at->toDateString();
        $data['reserve_time'] = $at->format('H:i');

        return $data;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('customer_name')
                ->label('Nama pemesan')
                ->required()
                ->maxLength(100),

            TextInput::make('customer_phone')
                ->label('No. telepon')
                ->tel()
                ->maxLength(20),

            Select::make('dining_table_id')
                ->label('Meja')
                ->required()
                ->native(false)
                ->options(fn () => DiningTable::query()
                    ->where('is_active', true)
                    ->orderBy('number')
                    ->get()
                    ->mapWithKeys(fn ($t) => [
                        $t->id => "{$t->number} · {$t->location->getLabel()} · {$t->capacity} kursi",
                    ])),

            TextInput::make('party_size')
                ->label('Jumlah tamu')
                ->required()
                ->numeric()
                ->minValue(1)
                ->maxValue(50)
                ->rule(fn (Get $get) => function (string $attribute, $value, Closure $fail) use ($get) {
                    $table = DiningTable::find($get('dining_table_id'));

                    if ($table && (int) $value > $table->capacity) {
                        $fail("Meja {$table->number} hanya muat {$table->capacity} orang.");
                    }
                }),

            DatePicker::make('reserve_date')
                ->label('Tanggal')
                ->required()
                ->native(false)
                ->displayFormat('d M Y')
                ->minDate(fn (string $operation) => $operation === 'create' ? today() : null)
                ->maxDate(now()->addDays(30)),

            Select::make('reserve_time')
                ->label('Jam')
                ->required()
                ->native(false)
                ->searchable()
                ->options(fn () => self::timeSlots())
                ->optionsLimit(200)
                ->helperText('Minimal 1 jam sebelum waktu kedatangan.')
                ->rule(fn (Get $get, $record, string $operation) => function (string $attribute, $value, Closure $fail) use ($get, $record, $operation) {
                    $date = $get('reserve_date');
                    $tableId = $get('dining_table_id');

                    if (! $date || ! $value) {
                        return;
                    }

                    $start = Carbon::parse($date . ' ' . $value);

                    if ($operation === 'create' && $start->lt(now()->addHour())) {
                        $fail('Reservasi minimal 1 jam sebelum waktu kedatangan.');

                        return;
                    }

                    if (! $tableId) {
                        return;
                    }

                    $span = Reservation::DURATION_MINUTES;

                    $clash = Reservation::query()
                        ->where('dining_table_id', $tableId)
                        ->where('status', ReservationStatus::Confirmed->value)
                        ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                        ->where('reserved_at', '>', $start->copy()->subMinutes($span))
                        ->where('reserved_at', '<', $start->copy()->addMinutes($span))
                        ->exists();

                    if ($clash) {
                        $fail('Meja ini sudah dipesan di sekitar jam tersebut (jeda minimal ' . $span . ' menit).');
                    }
                }),

            Textarea::make('notes')
                ->label('Catatan')
                ->rows(2)
                ->maxLength(255)
                ->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('reserved_at')
            ->recordUrl(null)
            ->recordAction(null)
            ->columns([
                TextColumn::make('customer_name')
                    ->label('Pemesan')
                    ->weight(FontWeight::Bold)
                    ->description(fn ($record) => $record->customer_phone)
                    ->searchable(['customer_name', 'customer_phone', 'code']),

                TextColumn::make('diningTable.number')
                    ->label('Meja'),

                TextColumn::make('party_size')
                    ->label('Tamu')
                    ->suffix(' orang'),

                TextColumn::make('reserved_at')
                    ->label('Waktu')
                    ->dateTime('d M Y, H:i')
                    ->description(fn ($record) => $record->reserved_at->diffForHumans()),

                TextColumn::make('arrived_at')
                    ->label('Datang')
                    ->dateTime('H:i')
                    ->placeholder('-'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->recordActions([
                Action::make('arrive')
                    ->label('Tamu datang')
                    ->icon('heroicon-m-check-badge')
                    ->color('success')
                    ->button()
                    ->visible(fn ($record) => $record->status === ReservationStatus::Confirmed)
                    ->disabled(fn ($record) => in_array($record->diningTable?->status, [
                        TableStatus::Occupied, TableStatus::Cleaning,
                    ], true))
                    ->tooltip(fn ($record) => match ($record->diningTable?->status) {
                        TableStatus::Occupied => 'Meja masih dipakai pelanggan lain',
                        TableStatus::Cleaning => 'Meja sedang dibersihkan',
                        default => null,
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Tamu sudah datang?')
                    ->modalDescription(fn ($record) => 'Meja ' . $record->diningTable?->number
                        . ' akan berstatus Terisi.'
                        . ($record->reserved_at->isFuture()
                            ? ' Tamu datang lebih awal dari jam reservasi (' . $record->reserved_at->format('H:i') . ').'
                            : ''))
                    ->action(function ($record) {

                        if (in_array($record->diningTable?->fresh()->status, [TableStatus::Occupied, TableStatus::Cleaning], true)) {
                            Notification::make()
                                ->title('Meja belum siap')
                                ->body('Meja masih dipakai atau sedang dibersihkan.')
                                ->warning()
                                ->send();

                            return;
                        }

                        $record->markArrived();

                        Notification::make()->title('Tamu dicatat sudah datang')->success()->send();
                    }),

                Action::make('arrived')
                    ->label('Sudah datang')
                    ->icon('heroicon-m-check-badge')
                    ->color('gray')
                    ->button()
                    ->visible(fn ($record) => $record->status === ReservationStatus::Arrived)
                    ->disabled()
                    ->tooltip(fn ($record) => $record->arrived_at
                        ? 'Datang pukul ' . $record->arrived_at->format('H:i')
                        : null),

                EditAction::make()
                    ->iconButton()
                    ->tooltip('Ubah reservasi')
                    ->closeModalByClickingAway(false)
                    ->mutateRecordDataUsing(fn (array $data) => self::split($data))
                    ->mutateDataUsing(fn (array $data) => self::combine($data))
                    ->visible(fn ($record) => $record->status === ReservationStatus::Confirmed),

                Action::make('cancel')
                    ->label('Batalkan')
                    ->icon('heroicon-m-x-circle')
                    ->color('danger')
                    ->iconButton()
                    ->tooltip('Batalkan reservasi')
                    ->visible(fn ($record) => $record->status === ReservationStatus::Confirmed)
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->cancel()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageReservations::route('/'),
        ];
    }
}
