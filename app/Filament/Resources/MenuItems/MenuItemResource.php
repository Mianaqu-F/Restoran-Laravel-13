<?php

namespace App\Filament\Resources\MenuItems;

use App\Filament\Resources\MenuItems\Pages\CreateMenuItem;
use App\Filament\Resources\MenuItems\Pages\EditMenuItem;
use App\Filament\Resources\MenuItems\Pages\ListMenuItems;
use App\Filament\Resources\MenuItems\Schemas\MenuItemForm;
use App\Filament\Resources\MenuItems\Tables\MenuItemsTable;
use App\Models\MenuItem;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MenuItemResource extends Resource
{
    protected static ?string $model = MenuItem::class;
    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::BookOpen;
    protected static ?string $modelLabel = 'Menu';
    protected static ?string $pluralModelLabel = 'Daftar menu';
    protected static ?string $navigationLabel = 'Daftar menu';
    protected static string|UnitEnum|null $navigationGroup = 'Menu';
    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return MenuItemForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MenuItemsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function canAccess(): bool
    {
        return User::currentHasRole('owner', 'cashier', 'kitchen');
    }

    public static function canCreate(): bool
    {
        return User::currentHasRole('owner');
    }

    public static function canEdit(Model $record): bool
    {
        return User::currentHasRole('owner');
    }

    public static function canDelete(Model $record): bool
    {
        return User::currentHasRole('owner');
    }

    public static function canDeleteAny(): bool
    {
        return User::currentHasRole('owner');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = MenuItem::query()
            ->where('track_stock', true)
            ->whereColumn('stock', '<=', 'low_stock_threshold')
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMenuItems::route('/'),
            'create' => CreateMenuItem::route('/create'),
            'edit' => EditMenuItem::route('/{record}/edit'),
        ];
    }
}
