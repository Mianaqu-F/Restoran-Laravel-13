<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;
use Illuminate\Support\Facades\Auth;

class UserResource extends Resource
{
    public const ROLES = [
        'owner' => 'Owner',
        'cashier' => 'Kasir',
        'kitchen' => 'Dapur',
    ];

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Pengguna';

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canAccess(): bool
    {
        return User::currentHasRole('owner');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Nama')
                ->required()
                ->maxLength(255),

            TextInput::make('email')
                ->label('Email')
                ->email()
                ->required()
                ->maxLength(255)
                ->unique(ignoreRecord: true)
                ->autocomplete(false),

            Select::make('role')
                ->label('Peran')
                ->options(self::ROLES)
                ->required()
                ->native(false)
                ->disabled(fn ($record) => $record !== null && $record->id === Auth::id()),

            TextInput::make('password')
                ->label('Kata sandi')
                ->password()
                ->revealable()
                ->minLength(8)
                ->autocomplete('new-password')
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn ($state) => filled($state))
                ->helperText(fn (string $operation) => $operation === 'edit'
                    ? 'Kosongkan kalau tidak ingin mengganti kata sandi.'
                    : 'Minimal 8 karakter.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->paginated(false)
            ->modifyQueryUsing(fn ($query) => $query->whereIn('role', array_keys(self::ROLES)))
            ->defaultSort('name')
            ->recordUrl(null)
            ->recordAction(null)
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->weight(FontWeight::Bold)
                    ->searchable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),

                TextColumn::make('role')
                    ->label('Peran')
                    ->badge()
                    ->formatStateUsing(fn ($state) => self::ROLES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'owner' => 'warning',
                        'cashier' => 'info',
                        'kitchen' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->since(),
            ])
            ->recordActions([
                EditAction::make()->iconButton()->tooltip('Ubah pengguna'),
                DeleteAction::make()
                    ->iconButton()
                    ->tooltip('Hapus pengguna')
                    ->closeModalByClickingAway(false)
                    ->visible(fn ($record) => $record->id !== Auth::id()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }
}
