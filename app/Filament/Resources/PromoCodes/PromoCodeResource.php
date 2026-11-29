<?php

namespace App\Filament\Resources\PromoCodes;

use App\Enums\PromoType;
use App\Filament\Resources\PromoCodes\Pages\ManagePromoCodes;
use App\Models\PromoCode;
use App\Models\User;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class PromoCodeResource extends Resource
{
    protected static ?string $model = PromoCode::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Menu';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Kode promo';

    protected static ?string $modelLabel = 'Kode promo';

    protected static ?string $pluralModelLabel = 'Kode promo';

    protected static ?string $recordTitleAttribute = 'code';

    public static function canAccess(): bool
    {
        return User::currentHasRole('owner');
    }

    protected static function isFixed(Get $get): bool
    {
        $type = $get('type');
        $type = $type instanceof PromoType ? $type->value : $type;

        return $type === PromoType::Fixed->value;
    }

    protected static function moneyMask(): RawJs
    {
        return RawJs::make('$money($input, \',\', \'.\', 0)');
    }

    protected static function intRule(int $min, ?int $max, string $name): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($min, $max, $name) {
            $digits = str_replace('.', '', (string) $value);

            if (! ctype_digit($digits)) {
                $fail("{$name} harus berupa angka.");

                return;
            }

            $number = (int) $digits;

            if ($number < $min) {
                $fail("{$name} minimal " . number_format($min, 0, ',', '.') . '.');
            }

            if ($max !== null && $number > $max) {
                $fail("{$name} maksimal " . number_format($max, 0, ',', '.') . '.');
            }
        };
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label('Kode')
                ->required()
                ->maxLength(30)
                ->alphaDash()
                ->dehydrateStateUsing(fn (?string $state) => $state ? PromoCode::normalize($state) : $state)
                ->unique(ignoreRecord: true)
                ->helperText('Huruf besar otomatis. Hanya huruf, angka, strip.')
                ->extraInputAttributes([
                    'class' => 'uppercase',
                    'x-on:input' => "const v = \$el.value.toUpperCase().replace(/[^A-Z0-9_-]/g, ''); if (v !== \$el.value) { \$el.value = v; \$el.dispatchEvent(new Event('input')) }",
                ])
                ->validationMessages([
                    'unique' => 'Kode ini sudah dipakai.',
                    'alpha_dash' => 'Kode hanya boleh huruf, angka, strip, dan garis bawah.',
                ]),

            TextInput::make('description')
                ->label('Keterangan')
                ->maxLength(120),

            Select::make('type')
                ->label('Jenis diskon')
                ->native(false)
                ->required()
                ->options(PromoType::class)
                ->default(PromoType::Percent->value)
                ->live()
                ->afterStateUpdated(fn (Set $set) => $set('value', null)),

            TextInput::make('value')
                ->label(fn (Get $get) => self::isFixed($get) ? 'Potongan' : 'Persentase')
                ->required()
                ->inputMode('numeric')
                ->mask(fn (Get $get) => self::isFixed($get) ? self::moneyMask() : RawJs::make("'999'"))
                ->stripCharacters('.')
                ->prefix(fn (Get $get) => self::isFixed($get) ? 'Rp' : null)
                ->suffix(fn (Get $get) => self::isFixed($get) ? null : '%')
                ->helperText(fn (Get $get) => self::isFixed($get) ? null : 'Antara 1 sampai 100.')
                ->rule(fn (Get $get) => self::intRule(1, self::isFixed($get) ? 100000000 : 100, 'Nilai')),

            TextInput::make('max_discount')
                ->label('Potongan maksimal')
                ->inputMode('numeric')
                ->mask(self::moneyMask())
                ->stripCharacters('.')
                ->prefix('Rp')
                ->visible(fn (Get $get) => ! self::isFixed($get))
                ->helperText('Kosongkan kalau tanpa batas.')
                ->rule(fn () => self::intRule(1, 100000000, 'Potongan maksimal')),

            TextInput::make('min_spend')
                ->label('Minimal belanja')
                ->inputMode('numeric')
                ->mask(self::moneyMask())
                ->stripCharacters('.')
                ->prefix('Rp')
                ->default(0)
                ->rule(fn () => self::intRule(0, 100000000, 'Minimal belanja')),

            DatePicker::make('starts_on')
                ->label('Mulai berlaku')
                ->native(false)
                ->displayFormat('d M Y')
                ->helperText('Kosongkan kalau langsung berlaku.'),

            DatePicker::make('ends_on')
                ->label('Berakhir (sampai tanggal ini)')
                ->native(false)
                ->displayFormat('d M Y')
                ->afterOrEqual('starts_on')
                ->validationMessages([
                    'after_or_equal' => 'Tanggal berakhir tidak boleh sebelum tanggal mulai.',
                ])
                ->helperText('Kosongkan kalau tanpa batas waktu.'),

            TextInput::make('usage_limit')
                ->label('Batas pemakaian')
                ->integer()
                ->minValue(1)
                ->maxValue(1000000)
                ->inputMode('numeric')
                ->suffix('kali')
                ->validationAttribute('batas pemakaian')
                ->helperText('Total pemakaian semua pelanggan. Kosongkan kalau tanpa batas.'),

            Toggle::make('is_active')
                ->label('Aktif')
                ->inline(false)
                ->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('5s')
            ->defaultSort('id', 'desc')
            ->recordUrl(null)
            ->recordAction(null)
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->weight(FontWeight::Bold)
                    ->fontFamily('mono')
                    ->copyable()
                    ->description(fn ($record) => $record->description)
                    ->searchable(),

                TextColumn::make('discount')
                    ->label('Diskon')
                    ->state(fn ($record) => $record->summary())
                    ->description(fn ($record) => $record->min_spend > 0
                        ? 'Min. Rp ' . number_format($record->min_spend, 0, ',', '.')
                        : 'Tanpa minimal'),

                TextColumn::make('usage')
                    ->label('Dipakai')
                    ->state(fn ($record) => $record->used_count . ' / ' . ($record->usage_limit ?? '∞')),

                TextColumn::make('period')
                    ->label('Berlaku')
                    ->state(fn ($record) => match (true) {
                        $record->starts_on && $record->ends_on => $record->starts_on->format('d M') . ' - ' . $record->ends_on->format('d M Y'),
                        (bool) $record->ends_on => 'Sampai ' . $record->ends_on->format('d M Y'),
                        (bool) $record->starts_on => 'Mulai ' . $record->starts_on->format('d M Y'),
                        default => 'Selalu',
                    }),

                TextColumn::make('status')
                    ->label('Status')
                    ->state(fn ($record) => $record->statusLabel())
                    ->badge()
                    ->color(fn (string $state) => $state === 'Aktif' ? 'success' : 'gray'),

                ToggleColumn::make('is_active')
                    ->label('Aktif')
                    ->state(fn (PromoCode $record) => $record->is_active && ! $record->isExpired())
                    ->disabled(fn (PromoCode $record) => $record->isExpired()),
            ])
            ->recordActions([
                EditAction::make()
                    ->closeModalByClickingAway(false),
                DeleteAction::make()
                    ->visible(fn ($record) => $record->used_count === 0)
                    ->modalDescription('Kode yang belum pernah dipakai boleh dihapus. Kode yang sudah dipakai cukup dinonaktifkan.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePromoCodes::route('/'),
        ];
    }
}
